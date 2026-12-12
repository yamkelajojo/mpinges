import { googleMapsUrl, openStreetMapUrl } from '@/lib/maps';

test('google maps deep link is built and encodes the address', () => {
  const url = googleMapsUrl({ line1: '1 Main Road', city: 'Johannesburg', country: 'ZA' });

  expect(url).toContain('https://www.google.com/maps/search/?api=1&query=');
  expect(decodeURIComponent(url)).toContain('Johannesburg');
  expect(decodeURIComponent(url)).toContain('ZA');
});

test('openstreetmap link uses coordinates', () => {
  const url = openStreetMapUrl(-26.2, 28.0);
  expect(url).toContain('openstreetmap.org');
  expect(url).toContain('mlat=-26.2');
  expect(url).toContain('mlon=28');
});
