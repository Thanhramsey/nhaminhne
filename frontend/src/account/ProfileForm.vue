<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { isAxiosError } from 'axios'
import { useAccount, api } from './store'
import DateField from '../calendar/DateField.vue'
import ContactFields from './ContactFields.vue'
import PaymentQr from './PaymentQr.vue'
import { contactDraft } from './contactFields'
import { today } from '../calendar/dates'
type Share = {
  family_group_id: number
  name: string
  show_birth: boolean
  show_gender: boolean
  show_nickname: boolean
  show_avatar: boolean
}
const account = useAccount(),
  user = computed(() => account.profile!.user)
const contacts = ref(contactDraft(user.value))
const username = ref(user.value.username)
const name = ref(user.value.name),
  email = ref(user.value.email || ''),
  nickname = ref(user.value.nickname ?? ''),
  gender = ref(user.value.gender ?? null)
const birthEnabled = ref(!!user.value.birth_on),
  birth = ref(user.value.birth_on ?? today()),
  password = ref(''),
  error = ref(''),
  saved = ref(false),
  shares = ref<Share[]>([]),
  sharingReady = ref(false),
  avatarInput = ref<HTMLInputElement>()
const secretChange = computed(
  () =>
    email.value.trim().toLowerCase() !==
      (user.value.email || '').toLowerCase() ||
    username.value.trim().toLowerCase() !== user.value.username,
)
const initials = computed(() =>
  user.value.name
    .trim()
    .split(/\s+/)
    .slice(-2)
    .map((s) => Array.from(s)[0])
    .join(''),
)
const controller = new AbortController(),
  signal = controller.signal
onUnmounted(() => {
  controller.abort()
  password.value = ''
})
function fail(e: unknown) {
  if (signal.aborted) return
  const status = isAxiosError(e) ? e.response?.status : 0
  error.value =
    status === 422
      ? 'Kiểm tra tên đăng nhập/email không trùng, điện thoại 7–15 chữ số, ngày sinh và mật khẩu hiện tại.'
      : status === 404
        ? 'Tư cách thành viên đã thay đổi; tải lại hồ sơ.'
        : status === 429
          ? 'Bạn thao tác nhiều lần, vui lòng thử lại sau một phút.'
          : 'Không cập nhật được hồ sơ, hãy kiểm tra kết nối.'
}
async function run(work: () => Promise<void>) {
  error.value = ''
  saved.value = false
  await account.run(async () => {
    try {
      await work()
    } catch (e) {
      if (isAxiosError(e) && [401, 419].includes(e.response?.status ?? 0))
        throw e
      fail(e)
    }
  })
}
onMounted(() =>
  run(async () => {
    shares.value = (await api.get('/me/profile-sharing', { signal })).data.items
    sharingReady.value = true
  }),
)
function save() {
  run(async () => {
    const result = await api.put(
      '/me/profile',
      {
        name: name.value,
        username: username.value,
        email: email.value || null,
        ...contacts.value,
        birth_on: birthEnabled.value ? birth.value : null,
        gender: gender.value,
        nickname: nickname.value,
        ...(secretChange.value ? { current_password: password.value } : {}),
      },
      { signal },
    )
    password.value = ''
    account.profile = result.data
    saved.value = true
  })
}
async function upload(event: Event) {
  const input = event.target as HTMLInputElement,
    file = input.files?.[0]
  if (!file) return
  if (
    !['image/jpeg', 'image/png', 'image/webp'].includes(file.type) ||
    file.size > 2 * 1024 * 1024
  ) {
    error.value = 'Chọn ảnh JPEG/PNG/WebP tối đa 2 MB.'
    input.value = ''
    return
  }
  await run(async () => {
    const body = new FormData()
    body.append('avatar', file)
    await api.post('/me/avatar', body, { signal })
    await account.load()
    saved.value = true
  })
  input.value = ''
}
function removeAvatar() {
  run(async () => {
    await api.delete('/me/avatar', { signal })
    await account.load()
    saved.value = true
  })
}
function saveShares() {
  run(async () => {
    await api.put(
      '/me/profile-sharing',
      {
        items: shares.value.map((row) => ({
          family_group_id: row.family_group_id,
          show_birth: row.show_birth,
          show_gender: row.show_gender,
          show_nickname: row.show_nickname,
          show_avatar: row.show_avatar,
        })),
      },
      { signal },
    )
    saved.value = true
  })
}
</script>
<template>
  <div class="profile-page">
    <section class="profile-hero">
      <span class="profile-avatar"
        ><img
          v-if="user.avatar_url"
          :src="user.avatar_url"
          alt="Ảnh đại diện của bạn"
        /><span v-else>{{ initials }}</span></span
      >
      <div>
        <h2>Thông tin tài khoản</h2>
        <p>
          {{ user.nickname || user.name }} · Hồ sơ của bạn, chia sẻ theo lựa
          chọn của bạn.
        </p>
        <div class="actions">
          <v-btn :disabled="account.busy" @click="avatarInput?.click()"
            >Đổi avatar</v-btn
          ><v-btn
            v-if="user.avatar_url"
            :disabled="account.busy"
            variant="text"
            color="error"
            @click="removeAvatar"
            >Xóa avatar</v-btn
          >
        </div>
       
      </div>
      <input
        ref="avatarInput"
        class="profile-file-input"
        type="file"
        accept="image/jpeg,image/png,image/webp"
        aria-label="Chọn ảnh đại diện"
        @change="upload"
      />
    </section>
    <p v-if="saved" role="status">Đã cập nhật thông tin tài khoản.</p>
    <p v-if="error" role="alert" class="text-error">{{ error }}</p>
    <section class="profile-basics">
      <form @submit.prevent="save" @input="saved = false">
        <fieldset :disabled="account.busy" class="profile-form-grid">
          <v-text-field
            variant="outlined"
            density="compact"
            hide-details="auto"
            v-model.trim="username"
            label="Tên đăng nhập"
            required
            minlength="3"
            maxlength="40"
            pattern="[a-zA-Z0-9][a-zA-Z0-9._-]{2,39}"
            autocomplete="username"
            persistent-hint
          />
          <v-text-field
            class="profile-display-name"
            variant="outlined"
            density="compact"
            hide-details="auto"
            v-model.trim="name"
            label="Tên hiển thị"
            required
            maxlength="80"
            autocomplete="name"
          />
          <v-text-field
            variant="outlined"
            density="compact"
            hide-details="auto"
            v-model.trim="nickname"
            label="Biệt danh / tên gọi ở nhà"
            maxlength="60"
            autocomplete="off"
          />
          <v-select
            variant="outlined"
            density="compact"
            hide-details="auto"
            v-model="gender"
            label="Giới tính"
            :items="[
              { title: 'Chưa khai báo', value: null },
              { title: 'Nam', value: 'male' },
              { title: 'Nữ', value: 'female' },
              { title: 'Khác', value: 'other' },
              { title: 'Không muốn tiết lộ', value: 'unspecified' },
            ]"
          />
          <v-text-field
            variant="outlined"
            density="compact"
            hide-details="auto"
            v-model.trim="email"
            label="Email liên hệ (tùy chọn)"
            type="email"
            maxlength="255"
            autocomplete="email"
          />
          <div class="profile-birth">
            <label
              ><input type="checkbox" v-model="birthEnabled" /> Khai báo ngày
              sinh</label
            ><DateField
              v-if="birthEnabled"
              v-model="birth"
              label="Ngày sinh tài khoản"
              earliest="1900-01-01"
              :latest="today()"
            />
          </div>
          <div class="profile-span">
            <ContactFields v-model="contacts" :disabled="account.busy" />
          </div>
          <div v-if="secretChange" class="profile-span">
            <p>
              Khi đổi tên đăng nhập, hãy dùng tên mới để đăng nhập. Đổi tên đăng
              nhập hoặc email sẽ kết thúc các phiên trên thiết bị khác.
            </p>
            <v-text-field
              variant="outlined"
              density="compact"
              hide-details="auto"
              v-model="password"
              label="Mật khẩu hiện tại"
              type="password"
              autocomplete="current-password"
              required
            />
            <p class="note">
              Cần xác nhận mật khẩu khi đổi tên đăng nhập hoặc email.
            </p>
          </div>
          <div class="profile-span">
            <v-btn type="submit" color="primary" :loading="account.busy"
              >Lưu thay đổi</v-btn
            >
          </div>
        </fieldset>
      </form>
    </section>
    <PaymentQr editor />
    <section>
      <h2>🌳 Chia sẻ trên gia phả</h2>
      <p>
        Mặc định hồ sơ riêng tư. Chỉ các trường bạn bật mới hiện trong từng đại
        gia đình. Thông tin liên hệ không tự chia sẻ. Chủ gia đình liên kết tài
        khoản với đúng người trong cây.
      </p>
      <form @submit.prevent="saveShares">
        <fieldset :disabled="account.busy || !sharingReady">
          <article
            v-for="row in shares"
            :key="row.family_group_id"
            class="profile-sharing"
          >
            <h3>{{ row.name }}</h3>
            <div>
              <label
                ><input type="checkbox" v-model="row.show_birth" /> Ngày
                sinh</label
              ><label
                ><input type="checkbox" v-model="row.show_gender" /> Giới
                tính</label
              ><label
                ><input type="checkbox" v-model="row.show_nickname" /> Biệt
                danh</label
              ><label
                ><input type="checkbox" v-model="row.show_avatar" />
                Avatar</label
              >
            </div>
          </article>
          <p v-if="sharingReady && !shares.length">
            Bạn chưa tham gia đại gia đình nào.
          </p>
          <v-btn
            v-if="shares.length"
            type="submit"
            color="primary"
            :disabled="account.busy"
            >Lưu chia sẻ gia phả</v-btn
          >
        </fieldset>
      </form>
    </section>
  </div>
</template>
<style>
.profile-page {
  width: 100%;
  min-width: 0;
  display: grid;
  grid-template-columns: minmax(0, 1fr);
  align-items: start;
  gap: 20px;
}
.profile-page > section,
.profile-hero {
  min-width: 0;
}

.profile-page section {
  max-width: none;
}
.profile-hero {
  display: flex;
  gap: 24px;
  align-items: center;
}
.profile-avatar {
  width: 104px;
  height: 104px;
  flex: 0 0 104px;
  display: grid;
  place-items: center;
  border-radius: 50%;
  background: var(--soft);
  color: var(--accent);
  font-size: 32px;
  font-weight: 700;
  overflow: hidden;
}
.profile-avatar img,
.account-avatar-image {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.profile-file-input {
  position: absolute;
  width: 1px;
  height: 1px;
  opacity: 0;
  overflow: hidden;
}
.profile-form-grid .v-input *,
.profile-form-grid input,
.profile-form-grid textarea {
  box-sizing: border-box;
}
.profile-form-grid > .v-input {
  min-width: 0;
}
.profile-form-grid .v-textarea .v-field__input {
  align-items: flex-start;
}
.profile-form-grid .v-text-field:not(.v-textarea) .v-field {
  min-height: 40px;
}
.profile-form-grid .profile-display-name .v-field {
  height: 40px;
  min-height: 40px;
}
.profile-form-grid .profile-display-name .v-field__input {
  height: 40px;
  min-height: 40px;
  align-items: center;
  padding-block: 0;
}

.profile-form-grid {
  display: grid;
  gap: 16px;
  grid-template-columns: minmax(0, 1fr);
}
.profile-page fieldset {
  border: 0;
  min-width: 0;
  padding: 0;
}
.profile-page .note {
  color: var(--muted);
  font-size: 14px;
  line-height: 1.7;
  margin-block: 12px;
}
.profile-page input[type='checkbox'] {
  width: 18px;
  height: 18px;
  vertical-align: middle;
  margin-right: 8px;
}
.profile-birth > label {
  display: block;
  margin-bottom: 16px;
}
.profile-sharing {
  padding: 16px;
  border: 1px solid var(--line);
  border-radius: 8px;
  margin: 16px 0;
}
.profile-sharing > div {
  display: flex;
  flex-wrap: wrap;
  gap: 16px;
  margin-top: 16px;
}
.profile-sharing label {
  min-height: 36px;
  display: flex;
  align-items: center;
}
@media (min-width: 800px) {
  .profile-page {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
  .profile-page > .profile-hero {
    grid-column: 1 / -1;
  }
  .profile-page > .profile-basics {
    grid-column: 1 / -1;
  }
  .profile-form-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
  .profile-span {
    grid-column: 1 / -1;
  }
}
@media (max-width: 599px) {
  .profile-page {
    gap: 14px;
  }
  .profile-hero {
    align-items: flex-start;
    gap: 14px;
  }
  .profile-avatar {
    width: 64px;
    height: 64px;
    flex-basis: 64px;
    font-size: 22px;
  }
}
</style>

<style>
.account-avatar-image {
  border-radius: 50%;
  display: block;
}
</style>
