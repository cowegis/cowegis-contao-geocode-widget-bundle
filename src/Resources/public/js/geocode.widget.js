/**
 * Coordinates stored in a single input as comma separated "latitude,longitude" value.
 */
class CowegisCombinedCoordinates {
    constructor(input) {
        this.input = input;
    }

    read() {
        return this.input.value ? this.input.value.split(/,/) : null;
    }

    write(latLng) {
        this.input.value = latLng ? (latLng.lat + ',' + latLng.lng) : '';
    }
}

/**
 * Coordinates stored in two separate inputs, one for the latitude and one for the longitude.
 */
class CowegisSplitCoordinates {
    constructor(latitudeInput, longitudeInput) {
        this.latitudeInput  = latitudeInput;
        this.longitudeInput = longitudeInput;
    }

    read() {
        var latitude  = this.latitudeInput.value;
        var longitude = this.longitudeInput.value;

        return (latitude !== '' && longitude !== '') ? [latitude, longitude] : null;
    }

    write(latLng) {
        this.latitudeInput.value  = latLng ? latLng.lat : '';
        this.longitudeInput.value = latLng ? latLng.lng : '';
    }
}

class CowegisGeocodeAbstractPicker {
    constructor(map, options) {
        this.options = options;
        this.map = map;
        this.marker = null;
    }

    show(position, radius) {
        if (!this.marker) {
            this._createMarker(position, radius);
        } else {
            this._updateCoordinates(position, radius);
        }

        this._panTo(position);
    }

    getLatLng() {
        return this.marker ? this.marker.getLatLng() : null;
    }

    getRadius() {
        return null;
    }

    _updateCoordinates(position) {
        this.marker.setLatLng(position);
    }
}

class CowegisGeocodeMarkerPicker extends CowegisGeocodeAbstractPicker {
    _panTo(position) {
        this.map.map.setZoom(this.map.map.getMaxZoom());
        this.map.map.panTo(position);
    }

    _createMarker(position) {
        this.marker = this.map.leaflet.marker(position, {draggable: true}).addTo(this.map.map);
        this.marker.on('dragend', function () {
            this.map.map.panTo(this.marker.getLatLng());
        }.bind(this));
    }
}

class CowegisGeocodeCirclePicker extends CowegisGeocodeAbstractPicker {
    getRadius() {
        if (!this.marker) {
            return '';
        }

        var radius = Math.round(this.marker.getRadius());

        if (this.options.radius.steps > 0) {
            radius = (this.options.radius.steps * Math.round(radius / this.options.radius.steps));
        }

        return radius;
    }

    _panTo() {
        this.map.map.fitBounds(this.marker.getBounds());
    }

    _createMarker(position, radius) {
        this.marker = this.map.leaflet.circle(position, { radius: radius || this.options.radius.default, pmIgnore: false });
        this.marker.addTo(this.map.map);

        this.marker.on('pm:markerdragend', function () {
            var radius = this.marker.getRadius();

            if (this.options.radius.steps > 0) {
                radius = (this.options.radius.steps * Math.round(radius / this.options.radius.steps));
            }

            if (this.options.radius.min > 0 && this.options.radius.min > radius) {
                radius = this.options.radius.min;
            }

            if (this.options.radius.max > 0 && this.options.radius.max < radius) {
                radius = this.options.radius.max;
            }

            if (radius !== this.marker.getRadius()) {
                this.marker.setRadius(radius);
            } else {
                this.marker.pm._outerMarker.setTooltipContent(this._formatRadius(radius));
            }

            this.map.map.fitBounds(this.marker.getBounds());
        }.bind(this));

        this._enableEditMode();
    }

    _updateCoordinates(position,radius) {
        this.marker.pm.disable();
        this.marker.setLatLng(position);

        if (radius !== undefined) {
            this.marker.setRadius(radius);
        }
        this.marker.pm.enable();
    }

    _enableEditMode() {
        this.marker.pm.enable();
        this.marker.pm._outerMarker.bindTooltip(
            this._formatRadius(this.marker.getRadius()),
            {permanent: true, direction: 'right', offset: [10, 0] }
        );
    }

    _formatRadius(radius) {
        var unit = 'm';

        radius = Math.floor(radius);

        if (radius > 1000) {
            unit   = 'km';
            radius = (radius / 1000).toFixed(1);
        }

        return radius.toString() + ' ' + unit;
    }
}

class CowegisGeocodeWidget {
    constructor(options) {
        this.options = Object.assign(
            {
                urlTemplate: 'https://{s}.tile.osm.org/{z}/{x}/{y}.png'
            },
            {
            mapTemplate: '<cowegis-editor id="cowegis_geocode_widget_map_{id}" class="cowegis-geocode-map" style="color-scheme: only light"></cowegis-editor>',
                modalWidth: 800,
                modalTitle: 'Choose coordinates',
                searchPositionLabel: 'Search',
                applyPositionLabel: 'Apply',
                confirmPositionLabel: 'Set as new position',
                okLabel: 'Ok',
                cancelLabel: 'Cancel',
                radius: null,
                bboxPadding: [0, 70],
                map: {
                    maxZoom: 15,
                    minZoom: 2,
                    center: [0,0],
                    zoom: 2
                }
            },
            options
        );

        this.mapOptions = {
            map: {
                options: this.options.map,
                controls: [{
                    controlId: 'geocoder',
                    type: 'geocoder',
                    options: {
                        defaultMarkGeocode: false,
                        collapsed: false,
                        placeholder: this.options.searchPositionLabel
                    }
                }],
                layers: [{
                    layerId: 'osm',
                    type: 'tileLayer',
                    urlTemplate: this.options.urlTemplate || 'https://{s}.tile.osm.org/{z}/{x}/{y}.png',
                    initialVisible: true,
                    options: {
                        attribution: this.options.attribution || '&copy; <a href="https://osm.org/copyright">OpenStreetMap</a> contributors'
                    },
                }],
            },
            assets: [{
                type: 'stylesheet',
                url: '/bundles/cowegisclient/css/cowegis.css'
            }]
        };

        this.root        = this.options.root;
        this.coordinates = CowegisGeocodeWidget.createCoordinates(this.root, this.options.input);
        this.toggle      = this.root.querySelector('[data-cowegis-geocode-toggle]');
        this.toggle.addEventListener('click', this._showMap.bind(this));
        this.radius      = null;
    }

    /**
     * Create the coordinates accessor for the inputs of the widget. Returns null if the inputs do not exist (yet).
     */
    static createCoordinates(root, input) {
        var find = function (key) {
            return root.querySelector('[data-coordinate="' + key + '"]');
        };

        if (input === 'split') {
            var latitude  = find('latitude');
            var longitude = find('longitude');

            return (latitude && longitude) ? new CowegisSplitCoordinates(latitude, longitude) : null;
        }

        var combined = find('combined');

        return combined ? new CowegisCombinedCoordinates(combined) : null;
    }

    _template(str, data) {
        return str.replace(/\{ *([\w_-]+) *\}/g, function (str, key) {
            var value = data[key];

            if (value === undefined) {
                throw new Error('No value provided for variable ' + str);

            } else if (typeof value === 'function') {
                value = value(data);
            }
            return value;
        });
    }

    _showMap(e) {
        e.preventDefault();
        e.stopPropagation();

        // Create modal window.
        var content = this._template(this.options.mapTemplate, this.options);
        this.modal  = this._createModal();

        this.modal.show({title: this.options.modalTitle, contents: content});

        // Initialize map after showing modal so element exists.
        this._createMap();
    }

    _createModal() {
        var modal = new SimpleModal({
            width: this.options.modalWidth,
            hideFooter: false,
            draggable: false,
            overlayOpacity: .5,
            btn_ok: Contao.lang.close,
            onShow: function () {
                document.body.setStyle('overflow', 'hidden');
            },
            onHide: function () {
                document.body.setStyle('overflow', 'auto');
            }
        });

        modal.addButton(Contao.lang.apply, 'btn', function () {
            this.coordinates.write(this.picker.getLatLng());

            if (this.radius) {
                this.radius.value = this.picker.getRadius();
            }

            modal.hide();
        }.bind(this));

        return modal;
    }

    /**
     * Find the radius input. It is looked up when the map is opened, as the radius field is optional. It might be
     * rendered after the widget or not at all, e.g. when it is not selected for editing multiple records.
     */
    _findRadiusInput() {
        return this.options.radius ? document.getElementById(this.options.radius.element) : null;
    }

    /**
     * Create the picker. A circle picker is used if the radius input exists, otherwise a marker picker.
     */
    _createPicker(map) {
        if (!this.radius) {
            return new CowegisGeocodeMarkerPicker(map, Object.assign({}, this.options, {radius: null}));
        }

        var radius = Object.assign({default: 0}, this.options.radius);

        if (this.radius.value !== '') {
            radius.default = parseInt(this.radius.value, 10) || radius.default;
        }

        return new CowegisGeocodeCirclePicker(map, Object.assign({}, this.options, {radius: radius}));
    }

    _createMap() {
        var map = document.getElementById('cowegis_geocode_widget_map_' + this.options.id);

        this.radius = this._findRadiusInput();

        var picker = this._createPicker(map);
        var radius = 0;

        this.picker = picker;
        var pickerOptions = this.options;

        map.addEventListener('cowegis:ready', function () {
            map.controls.geocoder.on('markgeocode', function (event) {
                picker.show(event.geocode.center);
            })

            map.map.on('click', function (event) {
                var marker = new map.leaflet.marker(event.latlng).addTo(map.map);
                var container = document.createElement('div');
                var okButton = document.createElement('button');
                var cancelButton = document.createElement('button');

                okButton.set('class', 'cowegis-geocode-btn').appendHTML(pickerOptions.okLabel);
                okButton.addEventListener('click', function (event) {
                    event.preventDefault();
                    event.stopPropagation();

                    picker.show(marker.getLatLng());
                    map.map.removeLayer(marker);
                }.bind(this));

                cancelButton.set('class', 'cowegis-geocode-btn').appendHTML(pickerOptions.cancelLabel);
                cancelButton.addEventListener('click', function (event) {
                    map.map.removeLayer(marker);
                });

                container.appendHTML('<h2>' + pickerOptions.confirmPositionLabel + '</h2>');
                container.appendChild(okButton);
                container.appendChild(cancelButton);

                marker.bindPopup(container, {
                    keepInView: true,
                    autoPanPaddingTopLeft: pickerOptions.bboxPadding,
                    autoClose: false,
                    closeOnClick: false,
                    closeButton: false
                }).openPopup();
            }.bind(this));

            var position = this.coordinates.read();

            if (position) {
                if (this.radius && this.radius.value !== '') {
                    radius = parseInt(this.radius.value, 10) || 0;
                }

                this.picker.show(map.leaflet.latLng(position), radius);
            }
        }.bind(this));

        this.mapOptions.map.controls[0].options.query
            = this._createQuery(this.options.geocode ? this.options.geocode.queryPattern : '');

        map.config = this.mapOptions;
    }

    _createQuery(queryPattern = '') {
        return queryPattern.replace(/#([^#]+)#/g, function (match, widgetId) {
            const widget = document.getElementById(widgetId);
            return widget ? widget.value : '';
        });
    }
}

(function () {
    if (window.cowegisGeocodeWidgetObserver) {
        return;
    }

    const selector = '[data-cowegis-geocode-widget]';

    function isReady(element, config) {
        // While the document is being parsed the inputs and the toggle might not exist yet, so initialization is
        // postponed until they are available. The optional radius input is looked up when the map is opened.
        if (!element.querySelector('[data-cowegis-geocode-toggle]')) {
            return false;
        }

        return !!CowegisGeocodeWidget.createCoordinates(element, config.input);
    }

    function initialize(element) {
        // Use a property instead of an attribute as marker. Turbo restores cached pages with cloned elements which
        // lose their event listeners, so they have to be initialized again.
        if (element.cowegisGeocodeWidget !== undefined) {
            return;
        }

        let config;

        try {
            config = JSON.parse(element.dataset.cowegisGeocodeWidget);
        } catch (error) {
            console.error('Invalid cowegis geocode widget configuration', element, error);
            element.cowegisGeocodeWidget = false;
            return;
        }

        if (!isReady(element, config)) {
            return;
        }

        config.root = element;

        element.cowegisGeocodeWidget = new CowegisGeocodeWidget(config);
    }

    function initializeAll() {
        document.querySelectorAll(selector).forEach(initialize);
    }

    window.cowegisGeocodeWidgetObserver = new MutationObserver(initializeAll);
    window.cowegisGeocodeWidgetObserver.observe(document.documentElement, {childList: true, subtree: true});

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeAll);
    }

    initializeAll();
}());
