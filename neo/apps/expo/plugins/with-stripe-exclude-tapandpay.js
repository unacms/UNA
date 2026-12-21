const fs = require('fs');
const path = require('path');
const { withDangerousMod, withProjectBuildGradle } = require('expo/config-plugins');

/**
 * Android build with Stripe, without Google's push-provisioning library.
 *
 * 1. Drop com.google.android.gms:play-services-tapandpay. stripe-react-native has a compileOnly
 *    dependency on stripe-android-issuing-push-provisioning, whose POM asks for tapandpay. Google
 *    gives that library only to approved partners; it is in no public Maven repo, so Gradle fails
 *    with "Could not find play-services-tapandpay". It is only needed for "Add to Google Wallet" of
 *    Stripe-issued cards, which the app does not use; Stripe looks the classes up by reflection.
 *
 * 2. Keep R8 on (release minify): tell it those classes may be missing, or it fails with
 *    "Missing classes detected while running R8".
 */
const MARKER = '// with-stripe-exclude-tapandpay';
const PROGUARD_MARKER = '# with-stripe-exclude-tapandpay';

const PROGUARD_RULES = `
${PROGUARD_MARKER}: Stripe push provisioning (Google Wallet for issued cards) is not in the app.
-dontwarn com.stripe.android.pushProvisioning.**
-dontwarn com.reactnativestripesdk.pushprovisioning.**
-dontwarn com.google.android.gms.tapandpay.**
`;

function excludeTapAndPay(contents) {
    if (contents.includes(MARKER)) return contents;
    return `${contents}
${MARKER}
allprojects {
    configurations.all {
        exclude group: 'com.google.android.gms', module: 'play-services-tapandpay'
    }
}
`;
}

function addProguardRules(contents) {
    if (contents.includes(PROGUARD_MARKER)) return contents;
    return contents + PROGUARD_RULES;
}

function withStripeExcludeTapAndPay(config) {
    config = withProjectBuildGradle(config, (config) => {
        config.modResults.contents = excludeTapAndPay(config.modResults.contents);
        return config;
    });
    return withDangerousMod(config, [
        'android',
        async (config) => {
            const file = path.join(config.modRequest.platformProjectRoot, 'app', 'proguard-rules.pro');
            const contents = fs.existsSync(file) ? fs.readFileSync(file, 'utf8') : '';
            fs.writeFileSync(file, addProguardRules(contents));
            return config;
        },
    ]);
}

module.exports = withStripeExcludeTapAndPay;
module.exports.excludeTapAndPay = excludeTapAndPay;
module.exports.addProguardRules = addProguardRules;
