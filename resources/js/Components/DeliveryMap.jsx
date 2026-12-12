import { MapContainer, TileLayer, CircleMarker } from 'react-leaflet';
import { Link } from '@shopify/polaris';
import { googleMapsUrl } from '@/lib/maps';

// Delivery location (D8): OSM map when coords exist, otherwise a Google Maps
// deep link. Free, no API key.
export function DeliveryMap({ lat, lng, address }) {
  if (lat == null || lng == null) {
    return (
      <Link url={googleMapsUrl(address ?? {})} external>
        Open in Google Maps
      </Link>
    );
  }

  return (
    <MapContainer center={[lat, lng]} zoom={15} style={{ height: 300, width: '100%' }}>
      <TileLayer
        url="https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png"
        attribution="&copy; OpenStreetMap contributors"
      />
      <CircleMarker center={[lat, lng]} radius={10} pathOptions={{ color: '#DA1884', fillOpacity: 0.7 }} />
    </MapContainer>
  );
}
