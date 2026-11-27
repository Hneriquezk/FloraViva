#include <WiFi.h>
#include <PubSubClient.h>
#include <mbedtls/md.h>
#include <WiFiClient.h>
#include "DHT.h"

constexpr int DHT_PIN = 15;
constexpr int PIR_PIN = 13;
constexpr unsigned long SEND_INTERVAL = 2000;
WiFiClient connection;
PubSubClient mqtt(connection);

String signMessage(const String& key, const char* message) {
  unsigned char digest[32];
  const auto* algorithm = mbedtls_md_info_from_type(MBEDTLS_MD_SHA256);
  if (mbedtls_md_hmac(algorithm, (const unsigned char*)key.c_str(), key.length(),
                      (const unsigned char*)message, strlen(message), digest) != 0) {
    return "";
  }
  char hex[65];
  for (size_t index = 0; index < sizeof(digest); index++) {
    snprintf(hex + 2 * index, 3, "%02x", (unsigned int)digest[index]);
  }
  return String(hex);
}

// Em um projeto compartilhado, deixe vazios e use o Monitor Serial.
int plantId = 0;
String deviceKey = "";
String topic;
const char* DEMO_CHANNEL = "";

// Valores de teste, pois o circuito nao possui sensores de solo e luz.
int soil = 50;
int light = 65;

DHT dht(DHT_PIN, DHT22);
String serialLine;
unsigned long lastSend = 0;

void handleSerial() {
  while (Serial.available()) {
    char character = Serial.read();
    if (character == '\r') continue;
    if (character != '\n') {
      if (serialLine.length() < 120) serialLine += character;
      continue;
    }

    int id = 0;
    int newSoil = 0;
    int newLight = 0;
    char key[65] = {};
    char extra;
    if (sscanf(serialLine.c_str(), "conectar %d %64[0-9a-f] %c", &id, key, &extra) == 2 &&
        id > 0 && strlen(key) == 64) {
      plantId = id;
      deviceKey = key;
      topic = "floraviva/demo/" + signMessage(deviceKey, "canal");
      Serial.println("Pareamento recebido. Aguardando envio.");
    } else if (sscanf(serialLine.c_str(), "simular %d %d %c", &newSoil, &newLight, &extra) == 2 &&
               newSoil >= 0 && newSoil <= 100 && newLight >= 0 && newLight <= 100) {
      soil = newSoil;
      light = newLight;
      Serial.println("Valores simulados atualizados.");
    } else if (serialLine.length()) {
      Serial.println("Use: conectar ID CHAVE ou simular SOLO LUZ");
    }
    serialLine = "";
  }
}

void setup() {
  Serial.begin(115200);
  pinMode(PIR_PIN, INPUT);
  dht.begin();

  WiFi.mode(WIFI_STA);
  WiFi.setAutoReconnect(true);
  WiFi.begin("Wokwi-GUEST", "", 6);
  mqtt.setServer("broker.emqx.io", 1883);
  mqtt.setSocketTimeout(4);
  mqtt.setBufferSize(512);
  if (DEMO_CHANNEL[0]) {
    topic = String("floraviva/public-demo/") + DEMO_CHANNEL;
    Serial.println("Canal automatico do FloraViva configurado.");
  } else {
    Serial.println("Conectando ao Wi-Fi. Use: conectar ID CHAVE");
  }
}

void loop() {
  handleSerial();
  mqtt.loop();
  if (millis() - lastSend < SEND_INTERVAL) {
    delay(10);
    return;
  }
  lastSend = millis();

  if (WiFi.status() != WL_CONNECTED) {
    Serial.println("Aguardando Wi-Fi...");
    return;
  }
  if (!topic.length()) return;

  if (!mqtt.connected()) {
    String clientId = "floraviva-" + String(esp_random(), HEX);
    if (!mqtt.connect(clientId.c_str())) {
      Serial.printf("Broker MQTT indisponivel (%d). Tentando novamente.\n", mqtt.state());
      return;
    }
  }

  float temperature = dht.readTemperature();
  if (isnan(temperature)) {
    Serial.println("Falha na leitura do DHT22.");
    return;
  }

  bool motion = digitalRead(PIR_PIN) == HIGH;
  char body[160];
  snprintf(body, sizeof(body),
           "{\"planta_id\":%d,\"umidade\":%d,\"luz\":%d,\"temperatura\":%.2f,\"movimento\":%s}",
           plantId, soil, light, temperature, motion ? "true" : "false");

  String packet = body;
  if (deviceKey.length()) {
    String signature = signMessage(deviceKey, body);
    if (!signature.length()) return;
    packet = signature + "\n" + body;
  }
  if (mqtt.publish(topic.c_str(), packet.c_str())) {
    Serial.println("Leitura enviada por MQTT. Veja a confirmacao no FloraViva.");
  } else {
    Serial.println("Falha ao enviar leitura por MQTT.");
  }
}