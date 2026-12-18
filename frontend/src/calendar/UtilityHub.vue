<script setup lang="ts">
import { computed } from 'vue'
const props = defineProps<{
  scope: 'personal' | 'household' | 'family_group'
  name: string
}>()
const emit = defineEmits<{ navigate: [key: string] }>()
const cards = computed(() =>
  [
    { key: 'documents', icon: '📄', title: 'Giấy tờ & hạn nhắc', text: 'Bảo hiểm, đăng kiểm, hộ chiếu và nhiều mốc nhắc trước.', show: props.scope !== 'family_group' },
    {
      key: 'readiness',
      icon: '🛡️',
      title: 'Kiểm tra ứng dụng',
      text: 'Kết nối, khả năng cài và bộ nhớ đệm trên thiết bị.',
      show: true,
    },
    {
      key: 'children',
      icon: '🧸',
      title: 'Bé nhà mình',
      text: 'Cột mốc, số đo và lịch tự nhập; xem trong phạm vi được chia sẻ.',
      show: true,
    },
    {
      key: 'debts',
      icon: '📓',
      title: 'Sổ nợ riêng',
      text: 'Cho vay, đi vay và các lần trả, chỉ mình bạn xem.',
      show: props.scope === 'personal',
    },
    {
      key: 'installments',
      icon: '💳',
      title: 'Quản lý trả góp',
      text: 'Tích kỳ đã đóng, theo dõi tiền tháng và phần còn lại.',
      show: props.scope !== 'family_group',
    },
    {
      key: 'savings',
      icon: '🐷',
      title: 'Quỹ tiết kiệm',
      text: 'Mục tiêu và khoản góp/rút trong sổ đang bật.',
      show: props.scope !== 'family_group',
    },
    {
      key: 'finance',
      icon: '👛',
      title: 'Sổ thu chi',
      text: 'Ví, thu chi và ngân sách trong đúng không gian.',
      show: props.scope !== 'family_group',
    },
    {
      key: 'activities',
      icon: '🎉',
      title: 'Lên kèo & chia tiền',
      text: 'Hẹn gặp, bình chọn và chia khoản chi chung.',
      show: props.scope === 'family_group',
    },
    {
      key: 'countdowns',
      icon: '⏳',
      title: 'Đếm ngược ngày',
      text: 'Cùng chờ những cột mốc đáng nhớ của nhà mình.',
      show: props.scope === 'household',
    },
    {
      key: 'trips',
      icon: '🧳',
      title: 'Checklist chuyến đi',
      text: 'Du lịch hay về quê, chuẩn bị đủ và cùng đánh dấu.',
      show: props.scope === 'household',
    },
    {
      key: 'contacts',
      icon: '📒',
      title: 'Sổ tay gia đình',
      text: 'Thợ sửa chữa, cửa hàng và liên hệ hữu ích.',
      show: props.scope === 'household',
    },
    {
      key: 'items',
      icon: '🔎',
      title: 'Đồ này cất đâu',
      text: 'Tìm đồ theo phòng, tủ, ngăn và theo dõi cho mượn.',
      show: props.scope === 'household',
    },
    {
      key: 'kitchen',
      icon: '🍲',
      title: 'Căn bếp nhà mình',
      text: 'Món ăn, thực đơn, tủ lạnh, đi chợ và giá lần trước.',
      show: props.scope === 'household',
    },
    {
      key: 'registry',
      icon: props.scope === 'family_group' ? '🌳' : '🏡',
      title: props.scope === 'family_group' ? 'Gia phả' : 'Sổ gia đình',
      text:
        props.scope === 'family_group'
          ? 'Kết nối các thế hệ và ngày giỗ trong đại gia đình.'
          : 'Bảo hành, xe cộ và những khoản định kỳ cần nhớ.',
      show: true,
    },
    {
      key: 'calculator',
      icon: '🧮',
      title: 'Bộ tính toán',
      text: 'Tính nhanh theo các giả định bạn chủ động nhập.',
      show: true,
    },
  ].filter((card) => card.show),
)
</script>
<template>
  <div class="utility-hub">
    <div class="utility-intro">
      <p class="utility-kicker">CHUYỆN NHÀ NHẸ NHÀNG HƠN</p>
      <h2>Mọi tiện ích, ngay trong nhà mình</h2>
      <p>Chọn công cụ bạn cần cho {{ name }}. Mỗi việc một chỗ, mở là dùng.</p>
    </div>
    <div class="utility-grid">
      <button
        v-for="card in cards"
        :key="card.key"
        class="utility-card"
        :aria-label="
          (card.key === 'finance' || card.key === 'activities'
            ? ''
            : card.icon + ' ') + card.title
        "
        @click="emit('navigate', card.key)"
      >
        <span class="utility-icon" aria-hidden="true">{{ card.icon }}</span>
        <span class="utility-card-content"
          ><strong>{{ card.title }}</strong
          ><span>{{ card.text }}</span></span
        >
        <span class="utility-arrow" aria-hidden="true">↗</span>
      </button>
    </div>
    <section class="utility-converter"><slot /></section>
  </div>
</template>
<style>
.utility-hub {
  width: 100%;
  min-width: 0;
}
.utility-intro {
  margin-bottom: 24px;
}
.utility-intro h2 {
  font-size: clamp(20px, 2vw, 28px);
  margin: 8px 0;
}
.utility-intro p {
  margin: 8px 0;
  color: var(--muted);
}
.utility-intro .utility-kicker {
  font-size: 12px;
  font-weight: 700;
  letter-spacing: 1.4px;
  color: rgb(var(--v-theme-primary));
}
.utility-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(290px, 100%), 1fr));
  gap: 20px;
  margin-bottom: 28px;
}
.utility-card {
  display: flex;
  align-items: flex-start;
  gap: 16px;
  padding: 24px;
  min-height: 156px;
  border: 1px solid var(--line);
  border-radius: 8px;
  background: var(--card);
  color: inherit;
  text-align: left;
  width: 100%;
  transition:
    border-color 0.15s,
    box-shadow 0.15s;
}
.utility-card:hover,
.utility-card:focus-visible {
  border-color: rgb(var(--v-theme-primary));
  box-shadow: 0 4px 16px rgb(0 0 0 / 6%);
}
.utility-card:focus-visible {
  outline: 2px solid rgb(var(--v-theme-primary));
  outline-offset: 3px;
}
.utility-icon {
  display: grid;
  place-items: center;
  font-size: 26px;
  width: 52px;
  height: 52px;
  border-radius: 8px;
  background: var(--soft);
  flex-shrink: 0;
}
.utility-card-content {
  display: grid;
  gap: 8px;
  min-width: 0;
}
.utility-card-content strong {
  font-size: 17px;
}
.utility-card-content > span {
  font-size: 14px;
  line-height: 1.7;
  color: var(--muted);
}
.utility-arrow {
  margin-left: auto;
  color: rgb(var(--v-theme-primary));
  font-size: 22px;
}
.utility-converter {
  width: 100%;
  max-width: none;
  margin: 0;
  display: grid;
  grid-template-columns: minmax(0, 1fr);
  gap: 20px;
}
.utility-converter h2 {
  margin: 0;
}
.utility-converter .converter-solar,
.utility-converter .converter-lunar {
  min-width: 0;
}
.utility-converter p {
  margin: 12px 0;
}
.utility-converter input[type='number'] {
  width: 100%;
  padding: 12px;
  border: 1px solid var(--line);
  border-radius: 6px;
  background: var(--card);
  color: inherit;
  min-height: 48px;
}
.utility-converter input[type='checkbox'] {
  width: 20px;
  height: 20px;
  vertical-align: middle;
  margin: 12px 4px 12px 0;
}
@media (min-width: 960px) {
  .utility-converter {
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
  }
  .utility-converter h2 {
    grid-column: 1/-1;
  }
}
@media (max-width: 599px) {
  .utility-card {
    padding: 20px;
    min-height: 132px;
  }
  .utility-grid {
    gap: 12px;
  }
}
</style>

<style>
@media (max-width: 599px) {
  .utility-intro {
    margin-bottom: 16px;
  }
  .utility-intro h2 {
    font-size: 20px;
  }
  .utility-intro p {
    font-size: 13px;
  }
  .utility-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 10px;
    margin-bottom: 18px;
  }
  .utility-card {
    flex-direction: column;
    align-items: center;
    justify-content: flex-start;
    padding: 12px 6px;
    min-height: 108px;
    gap: 8px;
    text-align: center;
    box-sizing: border-box;
  }
  .utility-icon {
    width: 40px;
    height: 40px;
    font-size: 23px;
  }
  .utility-card-content strong {
    font-size: 11px;
    line-height: 1.45;
    font-weight: 600;
  }
  .utility-card-content > span,
  .utility-arrow {
    display: none;
  }
}
</style>
