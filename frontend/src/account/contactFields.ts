export const contactGroups = [
  {
    title: 'Liên hệ',
    fields: [
      { key: 'phone_1', label: 'Số điện thoại 1', max: 24, type: 'tel' },
      { key: 'phone_2', label: 'Số điện thoại 2', max: 24, type: 'tel' },
    ],
  },
  {
    title: 'Mạng xã hội',
    fields: [
      { key: 'facebook', label: 'Facebook', max: 255, type: 'text' },
      { key: 'zalo', label: 'Zalo', max: 255, type: 'text' },
      { key: 'tiktok', label: 'TikTok', max: 255, type: 'text' },
      { key: 'instagram', label: 'Instagram', max: 255, type: 'text' },
    ],
  },
  {
    title: 'Thông tin thêm',
    fields: [
      { key: 'hometown', label: 'Quê quán', max: 100, type: 'text' },
      { key: 'address', label: 'Nơi ở hiện tại', max: 250, type: 'text' },
      { key: 'occupation', label: 'Nghề nghiệp', max: 100, type: 'text' },
    ],
  },
] as const
export type ContactKey =
  (typeof contactGroups)[number]['fields'][number]['key'] | 'bio'
export type ContactDetails = Record<ContactKey, string | null>
export function contactDraft(
  source: Partial<ContactDetails> = {},
): ContactDetails {
  return Object.fromEntries(
    [
      ...contactGroups.flatMap((group) =>
        group.fields.map((field) => field.key),
      ),
      'bio',
    ].map((key) => [key, source[key as ContactKey] || '']),
  ) as ContactDetails
}
