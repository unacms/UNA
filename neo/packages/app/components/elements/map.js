import { AppleMaps, GoogleMaps } from 'expo-maps';
import { Platform } from 'react-native';
import Constants from 'expo-constants';
import { View } from 'app/design/view'
import { BlockWrapper } from 'app/components/block-wrapper'
import { mapZoom } from './map-zoom';

// Google Maps on Android needs an API key at build time (GOOGLE_MAPS_API_KEY, android.config.googleMaps.apiKey):
// without one the SDK throws and takes the whole app down, so the block is left out instead.
const hasAndroidMapsKey = Constants.expoConfig?.extra?.hasAndroidMapsKey === true;

// Requires development build (not Expo Go).
export default function ElementMap({ data, height, blockWrapperProps }) {
    if (!data.location?.lat)
        return <></>

    if (Platform.OS === 'android' && !hasAndroidMapsKey)
        return null;

    const cameraPosition = {
        coordinates: { latitude: data.location.lat, longitude: data.location.lng },
        zoom: mapZoom(data.zoom),
    };

    const mapStyle = { flex: 1 };

    if (Platform.OS === 'ios') {
        return (
            <BlockWrapper {...blockWrapperProps}>
                <View className='w-full aspect-square' style={{ height }}>
                    <AppleMaps.View style={mapStyle} cameraPosition={cameraPosition} />
                </View>
            </BlockWrapper>
        );
    }
    if (Platform.OS === 'android') {
        return (
            <BlockWrapper {...blockWrapperProps}>
                <View className='w-full aspect-square' style={{ height }}>
                    <GoogleMaps.View style={mapStyle} cameraPosition={cameraPosition} />
                </View>
            </BlockWrapper>
        );
    }
    return null;
}