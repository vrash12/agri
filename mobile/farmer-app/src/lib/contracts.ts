import { z } from 'zod';

const text = z.string().max(2000);
const amount = z.number().finite().nullable();
export const profileSchema = z.object({
  name: text, registry_id: text, municipality: text, farm_location: text.nullable(),
  declared_area_ha: amount, ecosystem: text.nullable(),
});
export const assistanceSchema = z.object({
  id: z.number().int(), date: text.nullable(), category: text, item: text.nullable(),
  quantity: amount, unit: text.nullable(),
});
export const harvestSchema = z.object({
  id: z.number().int(), date: text.nullable(), commodity: text, season: text,
  year: z.number().int().nullable(), quantity: amount, unit: text.nullable(), parcel: text.nullable(),
});
export const parcelSchema = z.object({
  id: z.number().int(), name: text, area_ha: amount,
  crops: z.array(z.object({ crop: text, season: text })).max(10),
});
export const dashboardSchema = z.object({
  profile: profileSchema,
  totals: z.object({ parcels: z.number().int().nonnegative(), area_ha: amount,
    area_recorded: z.number().int().nonnegative(), assistance: z.number().int().nonnegative(), harvests: z.number().int().nonnegative() }),
  recent_assistance: z.array(assistanceSchema).max(3), recent_harvests: z.array(harvestSchema).max(3),
  as_of: text, period_label: text,
});
export const loginSchema = z.object({ token: z.string().regex(/^[1-9]\d{0,18}\|[A-Za-z0-9]{64}$/), expires_at: text, token_type: z.literal('Bearer') });
export const pageSchema = <T extends z.ZodType>(row: T) => z.object({
  data: z.array(row).max(15), page: z.number().int().positive(), next_page: z.number().int().positive().nullable(),
  crop_year: z.number().int().nullable(), as_of: text,
});
export type Dashboard = z.infer<typeof dashboardSchema>;
export type Profile = z.infer<typeof profileSchema>;
export type Parcel = z.infer<typeof parcelSchema>;
export type Assistance = z.infer<typeof assistanceSchema>;
export type Harvest = z.infer<typeof harvestSchema>;
export type RecordKind = 'parcels' | 'assistance' | 'harvests';
export type RecordPage<T> = { data: T[]; page: number; next_page: number | null; crop_year: number | null; as_of: string };

// Messages with the farmer's own LGU office and its announcements (server: FarmerMobileMessagesController).
export const messageSchema = z.object({
  id: z.number().int().positive(), from: z.enum(['farmer', 'office']), mine: z.boolean(),
  author: text, body: z.string().max(2000), sent_at: text.nullable(), sent_label: text,
});
export const threadSchema = z.object({
  data: z.array(messageSchema).max(30), older: z.number().int().positive().nullable(),
  office: text, unread: z.number().int().nonnegative(), as_of: text,
});
export const sentSchema = z.object({ message: messageSchema });
export const announcementSchema = z.object({
  id: z.number().int().positive(), title: z.string().max(200), body: z.string().max(2000),
  published_at: text.nullable(), published_label: text, expires_at: text.nullable(),
});
export const announcementPageSchema = z.object({
  data: z.array(announcementSchema).max(10), page: z.number().int().positive(),
  next_page: z.number().int().positive().nullable(), as_of: text,
});
export const notificationSchema = z.object({
  messages: z.number().int().nonnegative(), announcements: z.number().int().nonnegative(), as_of: text,
});
export type Message = z.infer<typeof messageSchema>;
export type Thread = z.infer<typeof threadSchema>;
export type Announcement = z.infer<typeof announcementSchema>;
export type Notifications = z.infer<typeof notificationSchema>;
