import type { Announcement, Assistance, Dashboard, Harvest, Notifications, Parcel, Thread } from './contracts';

// Fictional, bundled preview only. No account or farmer is created on any server.
export const sampleParcels: Parcel[] = [
  { id: 1, name: 'Riverside field', area_ha: 1.5, crops: [{ crop: 'Rice / Palay', season: 'Wet season' }] },
  { id: 2, name: 'North field', area_ha: 0.75, crops: [{ crop: 'Corn', season: 'Dry season' }] },
];
export const sampleAssistance: Assistance[] = [
  { id: 1, date: '2026-11-18', category: 'Rice seed', item: 'Certified rice seed', quantity: 40, unit: 'kg' },
  { id: 2, date: '2026-06-12', category: 'Fertilizer', item: 'Recorded fertilizer release', quantity: 2, unit: 'bags' },
];
export const sampleHarvests: Harvest[] = [
  { id: 1, date: '2026-10-22', commodity: 'Rice / Palay', season: 'Wet season', year: 2026, quantity: 6100, unit: 'kg', parcel: 'Riverside field' },
];
export const sampleDashboard: Dashboard = {
  profile: { name: 'Alex Santos · Sample farmer', registry_id: 'SAMPLE ONLY', municipality: 'Sample Municipality', farm_location: 'Sample barangay', declared_area_ha: 2.25, ecosystem: 'Irrigated lowland' },
  totals: { parcels: 2, area_ha: 2.25, area_recorded: 2, assistance: 2, harvests: 1 },
  recent_assistance: sampleAssistance, recent_harvests: sampleHarvests, as_of: '2026-11-25T00:00:00Z', period_label: 'All recorded years',
};

// Fictional preview conversation and notices; nothing is sent in sample mode.
export const sampleThread: Thread = {
  data: [
    { id: 1, from: 'farmer', mine: true, author: 'You', body: 'Good morning po. When is the next rice seed release?', sent_at: '2026-11-24T01:10:00Z', sent_label: 'Nov 24, 2026 · 9:10 AM' },
    { id: 2, from: 'office', mine: false, author: 'Sample Municipality agriculture office', body: 'Good morning! The next release is on Friday at the municipal gym, 8:00 AM. Please bring your farmer ID.', sent_at: '2026-11-24T02:05:00Z', sent_label: 'Nov 24, 2026 · 10:05 AM' },
  ],
  older: null, office: 'Sample Municipality agriculture office', unread: 1, as_of: '2026-11-25T00:00:00Z',
};
export const sampleAnnouncements: Announcement[] = [
  { id: 1, title: 'Certified rice seed release on Friday', body: 'Bring your farmer ID. Venue: municipal gym, 8:00 AM to 12:00 NN.', published_at: '2026-11-23T00:00:00Z', published_label: 'Nov 23, 2026 · 8:00 AM', expires_at: null },
];
export const sampleNotifications: Notifications = { messages: 1, announcements: 1, as_of: '2026-11-25T00:00:00Z' };
