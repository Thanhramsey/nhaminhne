<script setup lang="ts">
import { VTextarea } from 'vuetify/components'
import { ref } from 'vue'
import { units, type Recipe, type Ingredient } from './types'
const props = defineProps<{ recipe?: Recipe; busy: boolean }>()
const emit = defineEmits<{ save: [body: object]; close: [] }>()
const name = ref(props.recipe?.name ?? ''),
  minutes = ref(String(props.recipe?.minutes ?? 20)),
  servings = ref(String(props.recipe?.servings ?? 2)),
  method = ref(props.recipe?.method ?? '')
const ingredients = ref<Ingredient[]>(
  props.recipe?.ingredients.map((i) => ({ ...i })) ?? [
    { name: '', quantity: 100, unit: 'g' },
  ],
)
function save() {
  if (!name.value.trim() || !ingredients.value.length) return
  emit('save', {
    name: name.value,
    minutes: minutes.value,
    servings: servings.value,
    method: method.value,
    ingredients: ingredients.value,
    version: props.recipe?.version,
  })
}
</script>
<template>
  <section class="recipe-editor">
    <h2>{{ recipe ? 'Sửa món ăn' : 'Thêm món ăn' }}</h2>
    <form @submit.prevent="save">
      <fieldset :disabled="busy">
        <v-text-field
          label="Tên món"
          v-model.trim="name"
          maxlength="100"
          required
        />
        <div class="kitchen-pair">
          <v-text-field
            label="Thời gian (phút)"
            v-model="minutes"
            type="number"
            min="1"
            max="600"
            required
          /><v-text-field
            label="Khẩu phần"
            v-model="servings"
            type="number"
            min="1"
            max="50"
            required
          />
        </div>
        <h3>Nguyên liệu</h3>
        <div v-for="(item, i) in ingredients" :key="i" class="ingredient-form">
          <v-text-field
            :label="'Nguyên liệu ' + (i + 1)"
            v-model.trim="item.name"
            maxlength="80"
            required
            hide-details
          />
          <v-text-field
            :label="'Số lượng ' + (i + 1)"
            v-model.number="item.quantity"
            type="number"
            min="1"
            max="100000"
            required
            hide-details
          />
          <v-select
            :label="'Đơn vị ' + (i + 1)"
            v-model="item.unit"
            :items="units"
            hide-details
          />
          <v-btn variant="text" color="error" @click="ingredients.splice(i, 1)"
            >Bỏ</v-btn
          >
        </div>
        <v-btn
          variant="tonal"
          :disabled="ingredients.length >= 40"
          @click="ingredients.push({ name: '', quantity: 1, unit: 'phần' })"
          >Thêm nguyên liệu</v-btn
        >
        <v-textarea
          label="Cách làm hoặc ghi chú của nhà mình"
          v-model="method"
          maxlength="2000"
          rows="3"
        />
        <p>
          Lượng nguyên liệu là cho đúng khẩu phần đã ghi. Thực đơn và đi chợ
          dùng lượng này, chưa tự nhân số người.
        </p>
        <div class="actions">
          <v-btn color="primary" type="submit" :disabled="!ingredients.length"
            >Lưu món</v-btn
          ><v-btn @click="$emit('close')">Hủy</v-btn>
        </div>
      </fieldset>
    </form>
  </section>
</template>
