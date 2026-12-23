# ACLC Navigation for Android

This Android Studio project packages the campus website in an Android app named **ACLC Navigation**. The launcher icon uses the campus logo.

## Configure and build

1. Install Android Studio with Android SDK Platform 35 and JDK 17.
2. Open the `android` folder in Android Studio and allow Gradle sync to finish.
3. Run the app on a device or emulator. On first launch, enter the campus website address.
4. To create an installable APK, choose **Build > Build Bundle(s) / APK(s) > Build APK(s)** in Android Studio.
5. Android Studio saves the debug APK under `app/build/outputs/apk/debug/`.

From a terminal with JDK 17 and Android SDK Platform 35 installed, run `gradlew.bat assembleDebug` from this folder. To publish the build through the landing-page download button, copy `app/build/outputs/apk/debug/app-debug.apk` to `..\downloads\ACLC-Navigation.apk`.

The app does not contain PHP or a database; it connects to the live campus website. Use an HTTPS address for deployment. For local testing over Wi-Fi, enter the computer's private network address (for example `http://192.168.1.10/capstone/`) and make sure Apache allows devices on that network to connect. `localhost` on a phone refers to the phone itself, not the XAMPP computer. Plain HTTP is allowed only for localhost, Android emulators, and private IPv4 addresses.

The app remembers the campus website address on the device. It requests camera access only when a campus page asks to use the QR scanner.

The APK in `..\downloads\ACLC-Navigation.apk` is debug-signed for installation and testing. Use an organization-managed release signing key for production distribution.
