import DocumentService from '@typo3/core/document-service.js';
import FormEngine from '@typo3/backend/form-engine.js';

export class CoordinatesPickerElement {
    constructor(inputName, mapId) {
        this.inputName = inputName;

        DocumentService.ready().then(async () => {
            this.mapElement = document.querySelector(`#${mapId}`);
            this.reinitialize = FormEngine.reinitialize;
            FormEngine.reinitialize = async () => {
                this.reinitialize();
                if (this.mapElement) {
                    await this.initialize();
                }
            };
            if (this.mapElement) {
                await this.initialize();
            }
        });
    }

    async initialize() {
        const initialCoordinates = this.getCoordinates() || {
            latitude: 49.490395,
            longitude: 11.106203,
        };
        await this.initializeMap(initialCoordinates);
    }

    async initializeMap(coordinates) {
        const [{ Map }, { AdvancedMarkerElement }, { PlaceAutocompleteElement }] = await Promise.all([
            google.maps.importLibrary('maps'),
            google.maps.importLibrary('marker'),
            google.maps.importLibrary('places'),
        ]);

        const latLng = new google.maps.LatLng(coordinates.latitude, coordinates.longitude);

        this.map = new Map(this.mapElement, {
            center: latLng,
            clickableIcons: false,
            mapTypeId: google.maps.MapTypeId.ROADMAP,
            scrollwheel: false,
            streetViewControl: false,
            zoom: 16,
            // To use advanced markers without a custom map style, the documentation recommends setting the mapId to DEMO_MAP_ID
            // https://developers.google.com/maps/documentation/javascript/map-ids/mapid-over
            mapId: 'DEMO_MAP_ID',
        });

        this.placeAutocomplete = new PlaceAutocompleteElement({
            locationBias: latLng,
        });

        this.placeAutocomplete.style.border = 'none';
        this.placeAutocomplete.style.boxShadow = 'rgba(0, 0, 0, 0.3) 0px 1px 4px -1px';
        this.placeAutocomplete.style.colorScheme = 'none';
        this.placeAutocomplete.style.height = '40px';
        this.placeAutocomplete.style.marginTop = '10px';
        this.placeAutocomplete.style.right = '60px';

        this.placeAutocomplete.addEventListener('gmp-select', async ({ placePrediction }) => {
            const place = placePrediction.toPlace();
            await place.fetchFields({ fields: ['location'] });

            this.marker.position = place.location;
            this.map.setCenter(place.location);
            this.placeAutocomplete.locationBias = place.location;
            this.setCoordinates({
                latitude: place.location.lat(),
                longitude: place.location.lng(),
            });
        });

        this.map.controls[google.maps.ControlPosition.TOP_LEFT].push(this.placeAutocomplete);

        this.marker = new AdvancedMarkerElement({
            gmpDraggable: true,
            map: this.map,
            position: latLng,
        });

        this.marker.addListener('dragend', () => {
            this.placeAutocomplete.locationBias = this.marker.position;
            this.setCoordinates({
                latitude: this.marker.position.lat,
                longitude: this.marker.position.lng,
            });
        });

        this.map.addListener('click', event => {
            this.marker.position = event.latLng;
            this.setCoordinates({
                latitude: event.latLng.lat(),
                longitude: event.latLng.lng(),
            });
        });
    }

    getCoordinates() {
        const field = document.querySelector(`input[name="${this.inputName}"]`);
        const coordinates = JSON.parse(field.value || '{}');
        if (coordinates.latitude && coordinates.longitude) {
            return coordinates;
        }
        return null;
    }

    setCoordinates(coordinates) {
        const field = document.querySelector(`input[name="${this.inputName}"]`);
        field.value = JSON.stringify(coordinates);
    }
}
