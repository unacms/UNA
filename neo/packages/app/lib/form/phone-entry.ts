import { AsYouType, getCountryCallingCode, type CountryCode } from 'libphonenumber-js/min';

// The account form accepts international numbers with spaces. Never guess a country,
// trim the subscriber to a fixed length or silently throw away extension digits.
export function phoneEntry(text: string, country?: CountryCode, changeCountry = false): { value: string; country: string } {
    const value = text.trim();
    const original = { value, country: country || '' };
    if (!/^\+?[\d\s().-]+$/.test(value)) return original;
    const formatter = new AsYouType(country || undefined);
    formatter.input(value);
    const number = formatter.getNumber();
    if (!number) return original;
    if (changeCountry && country && value.startsWith('+')) {
        const prefix = getCountryCallingCode(country);
        if (prefix !== number.countryCallingCode)
            return phoneEntry('+' + prefix + ' ' + number.nationalNumber, country);
    }
    if (country && number.countryCallingCode !== getCountryCallingCode(country))
        original.country = '';
    if (!number.isPossible()) return original;
    return {
        value: number.formatInternational().replace(/[^\d+]+/g, ' ').trim(),
        country: number.country || original.country,
    };
}
