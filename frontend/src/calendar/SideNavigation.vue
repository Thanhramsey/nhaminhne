<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { scopes } from '../account/store'
import BrandMark from '../shared/BrandMark.vue'
import {
  mdiCalendarMultipleCheck,
  mdiWalletOutline,
  mdiChevronDoubleLeft,
  mdiChevronDoubleRight,
  mdiChevronDown,
  mdiAccountGroupOutline,
  mdiHomeOutline,
  mdiCalendarMonthOutline,
  mdiPlusCircle,
  mdiSwapHorizontal,
  mdiPiggyBankOutline,
  mdiNotebookOutline,
  mdiBabyFaceOutline,
  mdiPackageVariantClosed,
  mdiContactsOutline,
  mdiCarOutline,
  mdiShieldCheckOutline,
  mdiReceiptTextClockOutline,
  mdiBagSuitcaseOutline,
  mdiTimerSand,
  mdiCalculatorVariantOutline,
  mdiFamilyTree,
  mdiChevronUp,
} from '@mdi/js'
const props = defineProps<{
  space: { type: 'personal' | 'household' | 'family_group'; name: string }
  activeNavigation: string
  currentTab: string
  collapsed: boolean
  canAdd: boolean
  canAddFinance: boolean
}>()
const emit = defineEmits<{ navigate: [key: string]; toggle: [] }>()
const active = computed(() => props.space)
const activeNavigation = computed(() => props.activeNavigation)
const nav = computed(() => [
  ['home', 'Trang chủ', mdiHomeOutline],
  ['month', 'Lịch', mdiCalendarMonthOutline],
  ['add-finance', 'Thêm thu chi', mdiWalletOutline],
  ...(active.value.type === 'family_group'
    ? [['activities', 'Lên kèo', mdiCalendarMultipleCheck]]
    : [['finance', 'Thu chi', mdiWalletOutline]]),
  ['tools', 'Tiện ích', mdiSwapHorizontal],
  [
    'account',
    active.value.type === 'family_group' ? 'Thành viên' : 'Cá nhân',
    mdiAccountGroupOutline,
  ],
])

type NavLink = { key: string; label: string; icon: string }
type NavGroup = { id: string; title: string; items: NavLink[] }
const navGroups = computed<NavGroup[]>(() => {
  const scope = active.value.type
  const personal = scope === 'personal',
    household = scope === 'household',
    family = scope === 'family_group'
  const link = (key: string, label: string, icon: string): NavLink => ({
    key,
    label,
    icon,
  })
  return [
    {
      id: 'daily',
      title: 'Hằng ngày',
      items: [
        link('home', 'Trang chủ', mdiHomeOutline),
        link('month', 'Lịch', mdiCalendarMonthOutline),
        link('add', 'Thêm nhanh', mdiPlusCircle),
      ],
    },
    {
      id: 'money',
      title: 'Tài chính',
      items: family
        ? []
        : [
            link('finance', 'Thu chi', mdiWalletOutline),
            link('installments', 'Trả góp', mdiWalletOutline),
            link('savings', 'Quỹ tiết kiệm', mdiPiggyBankOutline),
            ...(personal
              ? [link('debts', 'Sổ nợ riêng', mdiNotebookOutline)]
              : []),
            link('registry:bills', 'Khoản định kỳ', mdiReceiptTextClockOutline),
          ],
    },
    {
      id: 'family',
      title: 'Gia đình & nhà cửa',
      items: personal
        ? [link('posts', 'Góc chia sẻ', mdiAccountGroupOutline), link('children', 'Bé nhà mình', mdiBabyFaceOutline)]
        : family
          ? [
              link('posts', 'Góc chia sẻ', mdiAccountGroupOutline),
              link('children', 'Bé nhà mình', mdiBabyFaceOutline),
              link('registry:people', 'Gia phả', mdiFamilyTree),
            ]
          : [
              link('posts', 'Góc chia sẻ', mdiAccountGroupOutline),
              link('children', 'Bé nhà mình', mdiBabyFaceOutline),
              link('items', 'Đồ cất đâu', mdiPackageVariantClosed),
              link(
                'registry:assets',
                'Đồ đạc & bảo hành',
                mdiShieldCheckOutline,
              ),
              link('registry:vehicles', 'Xe cộ', mdiCarOutline),
              link('contacts', 'Sổ tay gia đình', mdiContactsOutline),
            ],
    },
    {
      id: 'plans',
      title: 'Kế hoạch & gặp gỡ',
      items: household
        ? [
            link('trips', 'Checklist chuyến đi', mdiBagSuitcaseOutline),
            link('countdowns', 'Ngày đáng nhớ', mdiTimerSand),
          ]
        : family
          ? [link('activities', 'Lên kèo', mdiCalendarMultipleCheck)]
          : [],
    },
    {
      id: 'tools',
      title: 'Công cụ',
      items: [
        link('documents', family ? 'Giấy tờ được chia sẻ' : 'Giấy tờ & hạn nhắc', mdiShieldCheckOutline),
        link('tools', 'Tiện ích', mdiSwapHorizontal),
        link('calculator', 'Bộ tính toán', mdiCalculatorVariantOutline),
        link('readiness', 'Kiểm tra ứng dụng', mdiShieldCheckOutline),
      ],
    },
    {
      id: 'account',
      title: 'Quản lý',
      items: [
        link(
          'account',
          family ? 'Thành viên & tài khoản' : 'Cá nhân',
          mdiAccountGroupOutline,
        ),
      ],
    },
  ].filter((g) => g.items.length)
})
const groupOpen = ref<Record<string, boolean>>({
  daily: true,
  money: true,
  family: true,
  plans: false,
  tools: true,
  account: true,
})
function toggleGroup(id: string) {
  groupOpen.value[id] = groupOpen.value[id] === false
}
watch(
  activeNavigation,
  (key) => {
    const group = navGroups.value.find((g) =>
      g.items.some((i) => i.key === key),
    )
    if (group) groupOpen.value[group.id] = true
  },
  { immediate: true },
)
</script>
<template>
  <nav aria-label="Điều hướng chính" id="side-navigation">
    <div class="brand">
      <BrandMark :size="40" decorative /><strong>Nhà Mình Nè!</strong>
    </div>

    <div class="nav-body">
      <div class="nav-context">
        <span class="nav-context-dot"></span>
        <div>
          <small>{{ scopes[active.type] }}</small><strong>{{
            active.name
          }}</strong>
        </div>
      </div>
      <div
        v-for="group in navGroups"
        :key="group.id"
        class="nav-group"
        role="group"
        :aria-label="group.title"
      >
        <button
          class="nav-group-toggle"
          :aria-expanded="collapsed || groupOpen[group.id] !== false"
          :aria-controls="'nav-group-' + group.id"
          :aria-label="
            (groupOpen[group.id] === false ? 'Mở nhóm ' : 'Thu gọn nhóm ') +
            group.title
          "
          @click="toggleGroup(group.id)"
        >
          <span>{{ group.title }}</span><v-icon
            :icon="
              groupOpen[group.id] === false ? mdiChevronDown : mdiChevronUp
            "
            size="15"
          />
        </button>
        <div
          :id="'nav-group-' + group.id"
          v-show="collapsed || groupOpen[group.id] !== false"
          class="nav-group-items"
        >
          <button
            v-for="item in group.items"
            :key="item.key"
            :title="item.label"
            :aria-label="item.label"
            :aria-current="activeNavigation === item.key ? 'page' : undefined"
            :disabled="item.key === 'add' && !canAdd"
            @click="emit('navigate', item.key)"
          >
            <v-icon :icon="item.icon" size="21" /><span>{{ item.label }}</span
            ><span
              v-if="activeNavigation === item.key"
              class="nav-active-dot"
              aria-hidden="true"
            ></span>
          </button>
        </div>
      </div>
    </div>
    <div class="mobile-navigation">
      <button
        v-for="[key, name, icon] in nav"
        :key="key"
        :class="{ bookLink: key === 'finance' || key === 'activities' }"
        :title="key === 'add-finance' && !canAddFinance ? 'Chọn không gian cá nhân hoặc hộ có quyền ghi Thu chi' : name"
        :aria-label="name"
        :aria-current="key === currentTab ? 'page' : undefined"
        :disabled="key === 'add-finance' && !canAddFinance"
        @click="emit('navigate', key)"
      >
        <v-icon :icon="icon" size="23" /><span>{{ name }}</span>
      </button>
    </div>
    <button
      class="collapse-bottom"
      @click="emit('toggle')"
      :aria-expanded="!collapsed"
      :title="collapsed ? 'Mở rộng' : 'Thu gọn'"
    >
      <v-icon
        :icon="collapsed ? mdiChevronDoubleRight : mdiChevronDoubleLeft"
      /><span>Thu gọn</span>
    </button>
  </nav>
</template>
