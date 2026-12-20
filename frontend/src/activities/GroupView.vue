<script setup lang="ts">
import PagedHistory from "../shared/PagedHistory.vue"
import type { Expense } from "./types"
import { ref } from 'vue'
import {
  methods,
  stamp,
  type Group,
  type Send,
  type Pair,
  type Payment,
  type Summary,
} from './types'
import { money } from '../finance/ledger'
import { useAccount } from '../account/store'
import ExpenseForm from './ExpenseForm.vue'
import { useConfirmation } from '../shared/confirmation'

const ask = useConfirmation()
const props = defineProps<{
  info: Group
  busy: boolean
  send: Send
  plan?: Summary
}>()
defineEmits<{ plan: [id: number] }>()
const account = useAccount()
const user = account.profile!.user.id
const write = account.profile!.active.role !== 'viewer'
const add = ref(false)
const names = (id: number) =>
  props.info.members.find((m) => m.user_id === id)?.label
const status = {
  pending: 'Chờ bên nhận',
  received: 'Đã nhận',
  rejected: 'Bên nhận từ chối',
  cancelled: 'Bên trả đã rút',
}
async function pay(p: Pair) {
  if (
    await ask('Xác nhận',
      'Bạn đã trả ' +
        money(p.amount) +
        ' cho ' +
        names(p.recipient_id) +
        ' bên ngoài ứng dụng?',
    )
  )
    props.send('post', '/settlements', {
      recipient_id: p.recipient_id,
      amount: p.amount,
      request_id: crypto.randomUUID(),
    })
}
async function confirmPayment(
  p: Payment,
  next: 'received' | 'rejected' | 'cancelled',
) {
  if (
    await ask('Xác nhận',
      next === 'received'
        ? 'Bạn đã nhận đủ ' +
            money(p.amount) +
            ' từ ' +
            names(p.sender_id) +
            '?'
        : 'Dừng yêu cầu xác nhận này?',
    )
  )
    props.send('put', '/settlements/' + p.id, { status: next })
}
async function cancel(id: number) {
  if (
    await ask('Xác nhận hủy',
      'Hủy khoản chi sai? Lịch sử và các lần thanh toán đã nhận được giữ lại.',
    )
  )
    props.send('delete', '/expenses/' + id, {})
}
</script>
<template>
  <div class="activity-grid">
    <div>
      <section>
        <div class="activity-row">
          <h2>Tổng chi · {{ money(info.total) }}</h2>
          <v-btn
            v-if="write && !add"
            :disabled="busy"
            color="primary"
            @click="add = true"
            >Thêm khoản chi</v-btn
          >
        </div>
        <v-btn v-if="plan" variant="text" @click="$emit('plan', plan.id)"
          >Kèo · {{ plan.title }}</v-btn
        >
        <ExpenseForm
          v-if="add"
          :members="info.members"
          :busy="busy"
          :send="send"
          @close="add = false"
        />
        <p v-if="!info.expenses.length && !add">Chưa có khoản chi nào.</p>
        <PagedHistory :items="info.expenses" :text="(e: Expense) => e.title + ' ' + (names(e.payer_id) ?? '')" :busy="busy" v-slot="{ items }">
        <article v-for="e in items" :key="e.id">
          <div class="activity-row">
            <strong>{{ e.title }}</strong><strong>{{ money(e.amount) }}</strong>
          </div>
          <p>
            {{ names(e.payer_id) }} trả · {{ methods[e.method] }} ·
            {{ stamp(e.created_at) }}
          </p>
          <strong v-if="e.voided_at">Đã hủy · {{ stamp(e.voided_at) }}</strong>
          <details>
            <summary>Xem phần chia</summary>
            <p>Người ghi · {{ names(e.created_by) }}</p>
            <div v-for="s in e.shares" :key="s.user_id" class="activity-row">
              <span
                >{{ names(s.user_id)
                }}{{
                  e.method === 'weight'
                    ? ' × ' + s.units
                    : e.method === 'percent'
                      ? ' · ' + s.units / 100 + '%'
                      : ''
                }}</span
              ><b>{{ money(s.amount) }}</b>
            </div>
            <v-btn
              v-if="
                write &&
                !e.voided_at &&
                (e.created_by === user || info.creator === user)
              "
              variant="text"
              color="error"
              :disabled="busy"
              @click="cancel(e.id)"
              >Hủy khoản chi</v-btn
            >
          </details>
        </article>
        </PagedHistory>
      </section>
    </div>
    <div>
      <section>
        <h2>Số dư từng phần</h2>
        <div v-for="m in info.members" :key="m.user_id" class="activity-row">
          <span
            >{{ m.label }}{{ m.household_id ? ' · Hộ' : ''
            }}{{ m.active ? '' : ' · Ngừng tham gia' }}</span
          >
          <strong
            >{{
              m.balance > 0 ? 'Nhận ' : m.balance < 0 ? 'Trả ' : 'Đã cân bằng'
            }}{{ m.balance ? money(Math.abs(m.balance)) : '' }}</strong
          >
        </div>
        <p v-if="info.members.some((m) => !m.active)">
          Phần của thành viên không còn quyền ghi được giữ trong lịch sử. Hãy
          đối chiếu riêng với họ.
        </p>
      </section>
      <section>
        <h2>Đề xuất thanh toán</h2>
        <p>
          Chỉ ghi nhận tiền đã trả bên ngoài. Số dư thay đổi khi bên nhận xác
          nhận. Người đang chờ xác nhận tạm dừng đề xuất mới.
        </p>
        <p v-if="!info.suggestions.length">Không có đề xuất mới.</p>
        <article
          v-for="p in info.suggestions"
          :key="p.sender_id + '-' + p.recipient_id"
        >
          <strong
            >{{ names(p.sender_id) }} → {{ names(p.recipient_id) }} ·
            {{ money(p.amount) }}</strong
          >
          <div v-if="write && p.sender_id === user" class="actions">
            <v-btn :disabled="busy" color="primary" @click="pay(p)"
              >Tôi đã trả</v-btn
            >
          </div>
        </article>
      </section>
      <section v-if="info.settlements.length">
        <h2>Lịch sử thanh toán</h2>
        <PagedHistory :items="info.settlements" :text="(p: Payment) => (names(p.sender_id) ?? '') + ' ' + (names(p.recipient_id) ?? '') + ' ' + status[p.status]" :busy="busy" v-slot="{ items }">
        <article v-for="p in items" :key="p.id">
          <strong
            >{{ names(p.sender_id) }} → {{ names(p.recipient_id) }} ·
            {{ money(p.amount) }}</strong
          >
          <p>{{ status[p.status] }} · {{ stamp(p.updated_at) }}</p>
          <div v-if="write && p.status === 'pending'" class="actions">
            <template v-if="user === p.recipient_id">
              <v-btn
                color="primary"
                :disabled="busy"
                @click="confirmPayment(p, 'received')"
                >Đã nhận đủ</v-btn
              >
              <v-btn :disabled="busy" @click="confirmPayment(p, 'rejected')"
                >Chưa nhận</v-btn
              >
            </template>
            <v-btn
              v-if="user === p.sender_id"
              :disabled="busy"
              @click="confirmPayment(p, 'cancelled')"
              >Rút xác nhận</v-btn
            >
          </div>
        </article>
        </PagedHistory>
      </section>
    </div>
  </div>
</template>
