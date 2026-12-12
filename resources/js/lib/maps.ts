// Map URL builders (D8): Google Maps deep link + OpenStreetMap embed.
export function googleMapsUrl(address: {
  line1?: string;
  city?: string;
  state?: string;
  postal?: string;
  country?: string;
}): string {
  const parts = [address.line1, address.city, address.state, address.postal, address.country]
    .filter(Boolean)
    .join(', ');

  return `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(parts)}`;
}

export function openStreetMapUrl(lat: number, lng: number): string {
  return `https://www.openstreetmap.org/?mlat=${lat}&mlon=${lng}#map=15/${lat}/${lng}`;
}
