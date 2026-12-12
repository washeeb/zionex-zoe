# Phones and other computers

## 9.1 The address

Staff open `https://<address>/app/`; members (with the member app) open `https://<address>/my/`. The address is the
internet name, or inside the church the server's network address (shown at the end of the installation), for
example `https://192.168.1.20/app/`.

## 9.2 Trusting Zoe's own certificate (no internet name)

Without an internet name, Zoe makes its own certificate. Each phone or computer trusts it **once**:

1. On the device, open `http://<server address>/ca.crt` (plain `http`, not https). If port 80 was in use on the
   server, copy the file `ZionEXZoe-certificate.crt` from `C:\ZionEXZoe` to the device instead.
2. **Windows:** open the file → Install certificate → Local machine → *Trusted Root Certification Authorities*.
   **Android:** Settings → Security → Encryption & credentials → Install a certificate → CA certificate.
   **iPhone:** open the file, then Settings → Profile downloaded → Install, then Settings → General → About →
   Certificate trust settings → switch it on.
3. Open `https://<server address>/app/`: no warning appears.

**Why:** a browser only trusts certificates it knows. This one is made by your server alone, so each device is told
once that it belongs to the church. Never trust a certificate from anywhere else this way.

## 9.3 On the home screen

On a phone, open Zoe in the browser and choose **Add to Home screen** (Chrome: the menu; iPhone Safari: the share
button). Zoe then opens like an app.
