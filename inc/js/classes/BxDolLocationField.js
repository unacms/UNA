/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

// One request sequence per address. A manual edit takes precedence over a pending
// device prompt, reverse lookup or forward lookup, even on a form with several addresses.
function BxDolLocationField(field, name) {
    this.field = field;
    this.form = field.closest('form');
    this.name = name;
    this.request = 0;
    this.control = field.querySelector('.bx-location-current');
    this.status = field.querySelector('.bx-location-current [role="status"]');
    this.button = field.querySelector('.bx-location-current button');
    if (this.form) {
        this.form.addEventListener('reset', () => this.cancel());
        this.form.addEventListener('submit', event => {
            if (field.isConnected && field.hasAttribute('data-location-pending')) {
                event.preventDefault();
                event.stopImmediatePropagation();
            }
        }, true);
    }
}

BxDolLocationField.prototype.input = function (key) {
    return this.field.querySelector('[name="' + CSS.escape(this.name + '_' + key) + '"]');
};

BxDolLocationField.prototype.cancel = function () {
    ++this.request;
    this.edited = false;
    clearTimeout(this.timer);
    this.field.removeAttribute('data-location-pending');
    if (this.control) {
        this.button.removeAttribute('aria-disabled');
        this.status.textContent = '';
    }
};

BxDolLocationField.prototype.pending = function (request) {
    return this.field.isConnected && request === this.request;
};

BxDolLocationField.prototype.locate = function (reverse) {
    if (!this.control || !navigator.geolocation)
        return;

    this.control.hidden = false;
    this.button.addEventListener('click', () => {
        if (this.button.hasAttribute('aria-disabled'))
            return;

        this.cancel();
        const request = this.request;
        this.field.setAttribute('data-location-pending', '');
        this.button.setAttribute('aria-disabled', 'true');
        this.status.textContent = this.status.dataset.loading;
        for (const message of this.field.querySelectorAll('.bx-form-input-location-status'))
            message.hidden = true;
        const finish = apply => {
            if (!this.pending(request))
                return;

            this.cancel();
            if (apply) {
                apply();
                this.status.textContent = this.status.dataset.success;
            } else {
                this.status.textContent = this.status.dataset.failed;
            }
        };
        // Bound both the permission prompt and the provider callback.
        this.timer = setTimeout(() => finish(), 30000);
        navigator.geolocation.getCurrentPosition(position => {
            if (this.pending(request))
                reverse({lat: position.coords.latitude, lng: position.coords.longitude}, finish);
        }, () => finish(), {timeout: 15000});
    });
};

BxDolLocationField.prototype.address = function (address) {
    return {
        country: (address.country_code || '').toUpperCase(),
        state: address.state || '',
        city: address.city || address.town || address.village || address.suburb || '',
        zip: address.postcode || '',
        street: address.road || '',
        street_number: address.house_number || ''
    };
};

BxDolLocationField.prototype.showStatus = function (status, licence) {
    const messages = this.field.querySelectorAll('.bx-form-input-location-status');
    for (const message of messages)
        message.hidden = !message.classList.contains(status);
    this.field.querySelector('.bx-form-input-location-copyright').textContent = licence || '';
};

BxDolLocationField.prototype.plain = function (normalize) {
    const country = this.input('country');
    const located = this.input('lat').value && this.input('lng').value;
    const status = located ? 'ok' : 'fail';
    this.showStatus(country.value ? status : 'undef');

    this.locate((coords, finish) => {
        this.lookup('reverse', {lat: coords.lat, lon: coords.lng})
            .done(result => {
                const address = this.address(result?.address || {});
                if (!address.country || !Array.from(country.options).some(option => option.value === address.country)) {
                    finish();
                    return;
                }
                finish(() => {
                    for (const [key, value] of Object.entries({...address, ...coords})) {
                        const input = this.input(key);
                        if (input)
                            input.value = value;
                    }
                    $(country).trigger('change.select2');
                    this.field.querySelector('.bx-form-input-location-copyright').textContent = result.licence || '';
                });
            }).fail(() => finish());
    });

    // Editing back to the initial text before blur does not fire change.
    // Clear stale coordinates immediately, but send only committed addresses.
    $(this.field).on('input change focusout', 'input:not([type="hidden"]), select', event => {
        if (event.type === 'focusout' && !this.edited)
            return;

        this.cancel();
        this.input('lat').value = this.input('lng').value = '';
        this.edited = event.type === 'input';
        if (!country.value || this.edited) {
            this.showStatus('undef');
            return;
        }

        this.showStatus('loading');
        const request = this.request;
        this.field.setAttribute('data-location-pending', '');
        this.timer = setTimeout(() => this.search(this.queries(), normalize, request), 1500);
    });
};

BxDolLocationField.prototype.lookup = function (method, params) {
    const {server, email} = this.field.dataset;
    return $.ajax({
        url: server + '/' + method,
        dataType: 'json',
        timeout: 12000,
        data: {...params, format: 'json', addressdetails: 1, email}
    });
};

// Keep the existing full address, postal code and city/state fallback order.
BxDolLocationField.prototype.queries = function () {
    const base = {country: this.input('country').selectedOptions[0].text};
    const area = {...base};
    for (const key of ['state', 'city']) {
        const value = this.input(key).value;
        if (value)
            area[key] = value;
    }
    const full = {...area};
    const street = this.input('street')?.value;
    if (street)
        full.street = (this.input('street_number').value + ' ' + street).trim();

    const queries = [full];
    const zip = this.input('zip')?.value;
    if (zip) {
        full.postalcode = zip;
        if (street || area.city || area.state)
            queries.push({...base, postalcode: zip});
    }
    if (street || zip)
        queries.push(area);
    return queries;
};

BxDolLocationField.prototype.search = function (queries, normalize, request) {
    const fail = () => {
        if (this.pending(request)) {
            this.cancel();
            this.showStatus('fail');
        }
    };
    this.lookup('search', {...queries.shift(), limit: 1}).done(results => {
        if (!this.pending(request))
            return;

        const match = results?.[0];
        if (match?.lat == null || match.lon == null) {
            if (queries.length)
                this.search(queries, normalize, request);
            else
                fail();
            return;
        }

        this.cancel();
        this.input('lat').value = match.lat;
        this.input('lng').value = match.lon;
        const address = this.address(match.address || {});
        for (const key of ['city', 'state']) {
            const input = this.input(key);
            if (address[key] && (normalize || !input.value))
                input.value = address[key];
        }
        this.showStatus('ok', match.licence);
    }).fail(fail);
};

BxDolLocationField.prototype.google = function (reset, fill) {
    const input = this.field.querySelector('input[type="text"]');
    const apply = (place, coords) => {
        reset();
        input.value = place.formatted_address || place.name || input.value;
        this.input('lat').value = coords.lat;
        this.input('lng').value = coords.lng;
        fill(place.address_components);
    };

    input.addEventListener('input', () => {
        this.cancel();
        reset();
    });

    this.locate((coords, finish) => {
        new google.maps.Geocoder().geocode({location: coords}, (places, status) => {
            const place = places?.[0];
            if (status === google.maps.GeocoderStatus.OK && place?.formatted_address && place.address_components)
                finish(() => apply(place, coords));
            else
                finish();
        });
    });

    const autocomplete = new google.maps.places.Autocomplete(input);
    autocomplete.addListener('place_changed', () => {
        this.cancel();
        const place = autocomplete.getPlace();
        if (place?.geometry?.location && place.address_components)
            apply(place, {lat: place.geometry.location.lat(), lng: place.geometry.location.lng()});
        else
            reset();
    });
};
