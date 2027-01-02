const merge = require('deepmerge');
const withPinFbjni = require('./plugins/with-pin-fbjni');
const withStripeExcludeTapAndPay = require('./plugins/with-stripe-exclude-tapandpay');
let expoConfigCustom = {};
try {
    expoConfigCustom = require('app/customization/config/app.config.js');
} catch (e) { }

const expoConfig = {
    "name": "UNA",
    "slug": "neo",
    "scheme": "neo",
    "version": "1.0.0",
    // OTA (EAS Update): forks set EAS_PROJECT_ID / override updates via customization/config/app.config.js
    "runtimeVersion": {
        "policy": "appVersion",
    },
    "updates": {
        "enabled": false,
        "checkAutomatically": "ON_LOAD",
        "fallbackToCacheTimeout": 0,
        // Forks: set EAS_PROJECT_ID in env (or override updates.url / enabled in customization/config/app.config.js)
       // "url": `https://u.expo.dev/##EAS_PROJECT_ID##`,
    },
    "orientation": "portrait",
    "icon": "./assets/images/icon.png",
    "splash": {
        "image": "./assets/images/splash.png",
        "contentFit": "contain",
        "resizeMode": "contain",
        "timeout": 0,
        "backgroundColor": "#111827",
         // Expo 52+ splash plugin: centered logo size (dp). Fullscreen iOS via enableFullScreenImage_legacy.
        "imageWidth": 280,
        "enableFullScreenImage_legacy": true,
    },
    "experiments": {
        "autolinkingModuleResolution": true,
        // React Compiler via babel-preset-expo (app code only, not node_modules).
        // Same rules as web: components violating the Rules of React are skipped;
        // opt a file out with 'use no memo'. Forks: override in
        // customization/config/app.config.js (`experiments.reactCompiler: false`).
        "reactCompiler": true
    },
    "platforms": [
        "ios",
        "android"
    ],
    "userInterfaceStyle": "automatic",
    "ios": {
        "supportsTablet": true,
        "associatedDomains": ["neo.so"],
        "bundleIdentifier": "com.neo.so",
        "backgroundColor": "#111827",
        // The Icon Composer file: Xcode compiles its default, dark, clear and tinted versions, and
        // a flat icon for older iOS. Left out when a fork sets its own `icon` or `ios.icon`.
        "icon": "./assets/images/AppIcon.icon",
        "infoPlist": {
            "NSCameraUsageDescription": "Application uses the camera to take photos for your profile and posts, and for video during calls—for example, a profile picture or a video call.",
            "NSPhotoLibraryUsageDescription": "Application accesses your photo library so you can choose photos and videos for your profile, posts, and messages.",
            "NSPhotoLibraryAddUsageDescription": "Application can save photos to your library when you download images from the app.",
            "NSMicrophoneUsageDescription": "Application uses the microphone so others can hear you during voice and video calls in the app.",
            "NSCalendarsUsageDescription": "Application can add scheduled video calls and events to your calendar as reminders.",
            "NSLocationWhenInUseUsageDescription": "Application uses your location to show distance to events you've joined and to set a place on your profile or posts.",
            "UIUserInterfaceStyle": "Automatic",
            "OneSignal_disable_badge_clearing": "YES",
            "ITSAppUsesNonExemptEncryption": false
        },
        "entitlements": {
            "aps-environment": "development"
        }
    },
    "android": {
        "package": "com.neo.so",
        "softwareKeyboardLayoutMode": "resize",
        "permissions": [
            "android.permission.ACCESS_NETWORK_STATE",
            "android.permission.CAMERA",
            "android.permission.CAMERA_ROLL",
            "android.permission.INTERNET",
            "android.permission.MANAGE_OWN_CALLS",
            "android.permission.MODIFY_AUDIO_SETTINGS",
            "android.permission.RECORD_AUDIO",
            "android.permission.WAKE_LOCK",
            "android.permission.ACCESS_WIFI_STATE",
            "android.permission.ACCESS_FINE_LOCATION",
            "android.permission.ACCESS_COARSE_LOCATION",
            "android.permission.ACCESS_BACKGROUND_LOCATION",
            "android.permission.ACCESS_FINE_LOCATION",
            "android.permission.NFC",
            "android.permission.BLUETOOTH",
            "android.permission.BLUETOOTH_ADMIN",
            "android.permission.ACCESS_COARSE_LOCATION",
            "android.permission.ACCESS_FINE_LOCATION",
            "android.permission.BLUETOOTH_SCAN",
            "android.permission.BLUETOOTH_CONNECT",
            "android.permission.BLUETOOTH_ADVERTISE",
            "android.permission.WAKE_LOCK",
            "android.permission.RECEIVE_BOOT_COMPLETED",
            "com.google.android.c2dm.permission.RECEIVE",
            "android.permission.SCHEDULE_EXACT_ALARM",
            "android.permission.POST_NOTIFICATIONS"
        ],
        "adaptiveIcon": {
            "foregroundImage": "./assets/images/adaptive-icon.png",
            "backgroundColor": "#ffffff"
        },
        "config": {
            "googleMaps": {
                "apiKey": process.env.GOOGLE_MAPS_API_KEY
            }
        },
        "intentFilters": [
            {
                "action": "VIEW",
                "data": [
                    {
                        "scheme": "https",
                        "host": "neo.so",
                        "pathPrefix": "/"
                    }
                ],
                "category": ["BROWSABLE", "DEFAULT"]
            }
        ]
    },
    extra: {
        "eas": {
        "projectId": process.env.EAS_PROJECT_ID
        },
        "UNA_URL": process.env.UNA_URL,
        "API_PROXY_URL": process.env.API_PROXY_URL,
        "APP_ORIGIN": process.env.APP_ORIGIN,
        "PROTO": process.env.PROTO,
        "HOST": process.env.HOST,
        "PORT": process.env.PORT,
        "APP_URL": process.env.APP_URL,
        "GOOGLE_WEB_CLIENT_ID": process.env.GOOGLE_WEB_CLIENT_ID,
        "SOCKETS_HOST": process.env.SOCKETS_HOST,
        "SOCKETS_PORT": process.env.SOCKETS_PORT,
        "SOCKETS_KEY": process.env.SOCKETS_KEY,
        "EXPO_OS": "native",
    },
    plugins: [
        ["expo-sharing", {
            android: {
                enabled: true,
                singleShareMimeTypes: ["text/plain", "image/*", "video/*"],
                multipleShareMimeTypes: ["image/*", "video/*"],
            },
            ios: {
                // Expo's iOS handoff is experimental. A build can omit the extension.
                enabled: process.env.NEO_IOS_SHARE_EXTENSION !== 'false',
                activationRule: {
                    supportsText: true,
                    supportsWebUrlWithMaxCount: 1,
                    supportsImageWithMaxCount: 10,
                    supportsMovieWithMaxCount: 10,
                },
            },
        }],
        "expo-web-browser",
        "expo-font",
        ["expo-router", {}],
        [
            "expo-maps",
            {
                "requestLocationPermission": true,
                "locationPermission": "Allow $(PRODUCT_NAME) to use your location"
            }
        ],
        ["expo-video", {"supportsBackgroundPlayback": false, "supportsPictureInPicture": false}],
        [
            "expo-audio",
            {
                "microphonePermission": false,
                "recordAudioAndroid": false,
            },
        ],
        "./plugins/with-expo-audio-no-foreground-services.js",
        // Video calls of Messenger chats (LiveKit): WebRTC and the audio session.
        "@livekit/react-native-expo-plugin",
        "@config-plugins/react-native-webrtc",
        "./plugins/with-disable-enriched-markdown-math.js",
        "./plugins/with-stripe-disable-spm.js",
        // Lucide as native template images (iOS asset catalog, Android vector drawables)
        // for Expo UI buttons and NativeTabs (`expo_ui.iosIconSource` / `androidIconSource`).
        "./plugins/with-lucide-assets.js",
        // Android NativeTabs bar takes its items' height (no 80dp floor), so it
        // is shorter with `native.tab_labels` off.
        "./plugins/with-android-tab-bar-height.js",
        // Fonts picked for iOS / Android in customization/config/fonts.js
        // (embedded only when a platform uses a custom family, not 'system').
        "./plugins/with-app-fonts.js",
        [
            "expo-image-picker",
            {
                photosPermission: "Application accesses your photo library so you can choose photos and videos for your profile, posts, and messages.",
                cameraPermission: "Application uses the camera to take photos for your profile and posts, and for video during calls—for example, a profile picture or a video call.",
            },
        ],
        "expo-image",
        "expo-splash-screen",
        "expo-status-bar",
        // merchantIdentifier / enableGooglePay can be overridden in customization/config/app.config.js
        ["@stripe/stripe-react-native", { enableGooglePay: false }],
        ["expo-build-properties", 
            {
                ios: {
                    deploymentTarget: '16.4',
                },
                android: {
                    minSdkVersion: 29, // Android 10
                    compileSdkVersion: 37,
                    targetSdkVersion: 36,
                    buildToolsVersion: "36.0.0"
                }
            },
        ],
    ],
};

if (typeof (expoConfigCustom.ios?.infoPlist) !== 'undefined')
    expoConfig.ios.infoPlist = {};

if (typeof (expoConfigCustom.ios?.associatedDomains) !== 'undefined')
    expoConfig.ios.associatedDomains = [];

if (typeof (expoConfigCustom.android?.permissions) !== 'undefined')
    expoConfig.android.permissions = [];

if (typeof (expoConfigCustom.android?.intentFilters) !== 'undefined')
    expoConfig.android.intentFilters = [];

if (typeof (expoConfigCustom.plugins) !== 'undefined')
    expoConfig.plugins = [];

// A fork's own app icon wins on every platform: UNA's iOS appearances and Android adaptive icon
// would otherwise be used instead of the fork's top-level `icon`.
if (expoConfigCustom.icon !== undefined || expoConfigCustom.ios?.icon !== undefined)
    delete expoConfig.ios.icon;

if (expoConfigCustom.icon !== undefined && expoConfigCustom.android?.adaptiveIcon === undefined)
    delete expoConfig.android.adaptiveIcon;

const config = merge(expoConfig, expoConfigCustom);
// Expo strips android.config from the public manifest. Only publish whether the
// merged native build (including a fork's overrides) has a Maps key.
const mapsKey = config.android?.config?.googleMaps?.apiKey;
config.extra = {
    ...config.extra,
    hasAndroidMapsKey: typeof mapsKey === 'string' && mapsKey.trim().length > 0,
};

// Applied after the merge so forks that replace `plugins` still get them.
module.exports = withStripeExcludeTapAndPay(withPinFbjni(config));
