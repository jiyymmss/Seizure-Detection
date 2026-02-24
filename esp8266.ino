#include <WiFi.h>
#include <HTTPClient.h>

#define RX2_PIN 16

HardwareSerial MySerial(2); // Use UART2

const char* ssid = "OPPO";
const char* password = "absy2569";
const char* serverUrl = "http://10.117.165.162/final_tourette/save_health.php";

const int user_id = 2;

String nanoBuffer = "";

void setup() {
  Serial.begin(9600);
  MySerial.begin(9600, SERIAL_8N1, RX2_PIN);  // Communication with Arduino Nano
  delay(1000);

  Serial.println("ESP32 Ready");

  // WiFi connect
  WiFi.begin(ssid, password);
  Serial.print("Connecting to WiFi");

  while (WiFi.status() != WL_CONNECTED) {
    delay(500);
    Serial.print(".");
  }

  Serial.println("\n✅ Connected to WiFi");
}

void loop() {
  while (MySerial.available()) {
    char c = MySerial.read();

    if (c == '\n') {
      nanoBuffer.trim();

      if (nanoBuffer.length() > 0) {

        int bpm, breath, ticks;
        float temp, lat, lon;

        // Expect 6 values from Nano
        int parsed = sscanf(nanoBuffer.c_str(), "%d,%d,%d,%f,%f,%f",
                            &bpm, &breath, &ticks, &temp, &lat, &lon);

        if (parsed == 6) {
          Serial.println("📥 Received OK:");
          Serial.println(nanoBuffer);

          sendToServer(bpm, breath, ticks, temp, lat, lon);
        } else {
          Serial.println("❌ Parse Failed:");
          Serial.println(nanoBuffer);
        }
      }

      nanoBuffer = "";
    } else {
      nanoBuffer += c;
    }
  }
}

void sendToServer(int bpm, int breath, int ticks, float temp, float lat, float lon) {

  if (WiFi.status() == WL_CONNECTED) {

    HTTPClient http;

    http.begin(serverUrl);
    http.addHeader("Content-Type", "application/x-www-form-urlencoded");

    String postData =
      "user_id=" + String(user_id) +
      "&heartbeat=" + String(bpm) +
      "&breathing=" + String(breath) +
      "&speed=" + String(ticks) +
      "&temperature=" + String(temp, 2) +
      "&latitude=" + String(lat, 6) +
      "&longitude=" + String(lon, 6);

    Serial.println("📤 Sending:");
    Serial.println(postData);

    int httpCode = http.POST(postData);

    if (httpCode > 0) {
      Serial.printf("📡 HTTP %d\n", httpCode);
      Serial.println(http.getString());
    } else {
      Serial.printf("❌ HTTP Error: %d\n", httpCode);
    }

    http.end();
  } else {
    Serial.println("❌ WiFi Disconnected");
  }
}
