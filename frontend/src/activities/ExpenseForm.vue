<script setup lang="ts">
import { ref, computed } from 'vue'
import { methods, units, type Member, type Method, type Send } from './types'
import { money } from '../finance/ledger'
import { useAccount } from '../account/store'
import { useConfirmation } from '../shared/confirmation'

const ask = useConfirmation()
const props = defineProps<{ members: Member[]; busy: boolean; send: Send }>()
const emit = defineEmits<{ close: [] }>()
const title = ref(''),
  amount = ref(''),
  payer = ref(useAccount().profile!.user.id)
const choices = props.members
  .filter((m) => m.active)
  .map((m) => ({ title: m.label, value: m.user_id }))
const people = ref(choices.map((c) => c.value))
const method = ref<Method>('equal')
const values = ref<Record<number, string>>({})
const shares = computed(() =>
  people.value.map((id) => ({
    user_id: id,
    units: units(method.value, values.value[id] ?? ''),
  })),
)
const sum = computed(() => shares.value.reduce((s, p) => s + p.units, 0))
const validAmount = computed(() => /^[1-9]\d{0,11}$/.test(amount.value))
const valid = computed(
  () =>
    validAmount.value &&
    title.value &&
    people.value.length &&
    shares.value.every(
      (s) => s.units > 0 && (method.value !== 'weight' || s.units <= 1000000),
    ) &&
    (method.value !== 'fixed' || sum.value === Number(amount.value)) &&
    (method.value !== 'percent' || sum.value === 10000),
)
const request_id = crypto.randomUUID()
async function save() {
  if (!valid.value || !await ask('Ghi nhận', 'Ghi khoản chi này cho nhóm?')) return
  if (
    await props.send('post', '/expenses', {
      request_id,
      title: title.value,
      amount: amount.value,
      payer_id: payer.value,
      method: method.value,
      shares: shares.value,
    })
  )
    emit('close')
}
</script>
<template>
  <form @submit.prevent="save">
    <h3>Ghi khoản chi chung</h3>
    <v-text-field
      v-model.trim="title"
      label="Khoản chi"
      required
      maxlength="120"
      hide-details
    />
    <v-text-field
      v-model="amount"
      label="Số tiền (₫)"
      required
      inputmode="numeric"
      maxlength="12"
      :hint="validAmount ? money(amount) : 'Nhập số tiền nguyên VND'"
      persistent-hint
    />
    <v-select v-model="payer" label="Người trả" :items="choices" />
    <v-select
      v-model="people"
      multiple
      chips
      closable-chips
      label="Người hưởng"
      :items="choices"
    />
    <v-select
      v-model="method"
      @update:model-value="values = {}"
      label="Cách chia"
      :items="
        Object.entries(methods).map(([value, title]) => ({ value, title }))
      "
    />
    <template v-if="method !== 'equal'">
      <v-text-field
        v-for="id in people"
        :key="id"
        v-model="values[id]"
        :label="
          choices.find((c) => c.value === id)?.title + ' · ' + methods[method]
        "
        :inputmode="method === 'percent' ? 'decimal' : 'numeric'"
        required
        maxlength="12"
        hide-details
      />
      <p v-if="method === 'percent'">
        Tổng {{ Math.trunc(sum / 100) }},{{
          String(sum % 100).padStart(2, '0')
        }}% / 100% · Tối đa hai chữ số thập phân.
      </p>
      <p v-if="method === 'fixed'">
        Đã chia {{ money(sum) }} / {{ validAmount ? money(amount) : '…' }}
      </p>
      <p v-if="method === 'weight'">
        Mỗi trọng số là số nguyên từ 1 đến 1.000.000.
      </p>
    </template>
    <p v-else-if="people.length && validAmount">
      Mỗi phần {{ money(BigInt(amount) / BigInt(people.length)) }} · Dư
      {{ money(BigInt(amount) % BigInt(people.length)) }}
    </p>
    <p>
      Đồng lẻ ưu tiên phần dư lớn hơn. Nếu bằng nhau, mã thành viên nhỏ hơn nhận
      trước.
    </p>
    <div class="actions">
      <v-btn color="primary" type="submit" :disabled="!valid || busy"
        >Lưu khoản chi</v-btn
      ><v-btn :disabled="busy" @click="$emit('close')">Hủy</v-btn>
    </div>
  </form>
</template>
