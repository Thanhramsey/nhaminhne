<script setup lang="ts">
import { computed, ref, watch } from "vue";
import { mdiViewGridOutline, mdiFormatListBulleted } from "@mdi/js";
import { useAccount } from "../account/store";

const props = defineProps<{ preference: string }>();
const account = useAccount();
const key = computed(
  () =>
    `nhaminh.record-view.${account.profile?.user.id ?? "local"}.${props.preference}`,
);
const mode = ref<"cards" | "list">("cards");
watch(
  key,
  () => {
    try {
      mode.value =
        localStorage.getItem(key.value) === "list" ? "list" : "cards";
    } catch {
      mode.value = "cards";
    }
  },
  { immediate: true },
);
function select(value: "cards" | "list") {
  mode.value = value;
  try {
    localStorage.setItem(key.value, value);
  } catch {
    /* Still works for this visit. */
  }
}
</script>

<template>
  <div class="record-view" :class="{ 'record-view-list': mode === 'list' }">
    <div class="record-view-controls" :class="{ integrated: !!$slots['toolbar-start'] }">
      <slot name="toolbar-start" />
    <div class="record-view-toolbar" role="group" aria-label="Kiểu xem bản ghi">
      <button
        type="button"
        aria-label="Xem dạng thẻ"
        title="Xem dạng thẻ"
        :aria-pressed="mode === 'cards'"
        @click="select('cards')"
      >
        <v-icon :icon="mdiViewGridOutline" size="18" /><span
          class="record-view-label"
          >Thẻ</span
        >
      </button>
      <button
        type="button"
        aria-label="Xem dạng danh sách"
        title="Xem dạng danh sách"
        :aria-pressed="mode === 'list'"
        @click="select('list')"
      >
        <v-icon :icon="mdiFormatListBulleted" size="18" /><span
          class="record-view-label"
          >Danh sách</span
        >
      </button>
    </div>
    </div>
    <slot />
  </div>
</template>

<style scoped>
.record-view {
  width: 100%;
  min-width: 0;
  container-type: inline-size;
}
.record-view-controls.integrated {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 12px;
}
.record-view-controls.integrated .record-view-toolbar {
  flex-shrink: 0;
  margin: 0;
}
.record-view-toolbar {
  display: flex;
  justify-content: flex-end;
  gap: 2px;
  margin: 0 0 16px;
  padding: 4px;
  border: 1px solid var(--line);
  border-radius: 12px;
  background: var(--shade);
  width: fit-content;
  margin-left: auto;
}
.record-view-toolbar button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 7px;
  min-height: 44px;
  padding: 8px 14px;
  border-radius: 8px;
  background: transparent;
  color: var(--muted);
  font: inherit;
  font-size: 12px;
  cursor: pointer;
}
.record-view-toolbar button[aria-pressed="true"] {
  background: var(--card);
  color: var(--ink);
  box-shadow: 0 1px 4px #14354812;
  font-weight: 600;
}
.record-view-toolbar button:focus-visible {
  outline: 2px solid var(--accent);
  outline-offset: 2px;
}
.record-view :deep([data-records]) {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(min(300px, 100%), 1fr));
  gap: 16px;
  align-items: stretch;
}
.record-view :deep([data-records] > *) {
  min-width: 0;
  margin: 0;
  padding: 20px;
  border: 1px solid var(--line);
  border-radius: 14px;
  background: var(--card);
  box-shadow: 0 2px 8px #14354804;
  overflow-wrap: anywhere;
}
.record-view :deep([data-records] > section) {
  display: flex;
  flex-direction: column;
  gap: 18px;
}
.record-view :deep(.record-heading) {
  min-width: 0;
  display: grid;
  gap: 6px;
}
.record-view :deep(.record-heading h3) {
  margin: 0;
  color: var(--ink);
  font-size: 16px;
  line-height: 1.5;
  font-weight: 700;
  letter-spacing: -0.2px;
}
.record-view :deep(.record-heading > span) {
  color: var(--muted);
  font-size: 12px;
}
.record-view :deep(.record-heading > div) {
  gap: 8px;
  align-items: flex-start;
}
.record-view :deep(.record-heading > div > span) {
  font-size: 11px;
  padding: 4px 8px;
  border-radius: 6px;
  background: var(--shade);
  color: var(--muted);
  white-space: normal;
}
.record-view :deep(.record-body) {
  min-width: 0;
  display: grid;
  align-content: start;
  gap: 9px;
  color: var(--muted);
  font-size: 13px;
  line-height: 1.65;
}
.record-view :deep(.record-body > *) {
  min-width: 0;
  margin: 0;
}
.record-view :deep(.record-body strong),
.record-view :deep(.record-body h3) {
  color: var(--ink);
}
.record-view :deep(.record-body .savings-balance) {
  color: var(--ink);
  font-size: 24px;
  letter-spacing: -0.6px;
  font-weight: 700;
}
.record-view :deep(.record-actions) {
  display: flex;
  flex-direction: column;
  gap: 8px;
  margin-top: auto;
  padding-top: 14px;
  border-top: 1px solid var(--line);
}
.record-view :deep(.record-actions:empty) {
  display: none;
}
.record-view :deep(.record-actions:not(:has(button, a, summary))) {
  display: none;
}
.record-view :deep(.record-actions .actions) {
  margin: 0;
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
}
.record-view :deep(.record-actions .v-btn) {
  min-height: 44px;
  font-size: 12px;
  padding-inline: 10px;
  letter-spacing: 0;
}
.record-view :deep(.record-actions details) {
  font-size: 12px;
}
.record-view :deep(.record-actions summary) {
  line-height: 1.6;
  padding: 10px 0;
  color: var(--muted);
}
.record-view :deep(.recipe-card > .record-heading > button) {
  text-align: left;
  padding: 0;
  display: grid;
  gap: 8px;
}
.record-view :deep(.recipe-card > .record-heading > button > *) {
  margin: 0;
}
.record-view :deep(.recipe-card > .record-heading > button > span) {
  width: 42px;
  height: 42px;
  display: grid;
  place-items: center;
  background: var(--shade);
  border-radius: 12px;
  font-size: 24px;
}
.record-view :deep(.recipe-card small) {
  color: var(--muted);
  font-size: 12px;
  line-height: 1.6;
}
.record-view :deep(.countdown-number) {
  display: flex;
  gap: 8px;
  align-items: baseline;
  color: var(--muted);
}
.record-view :deep(.countdown-number strong) {
  color: var(--ink);
  font-size: 38px;
  letter-spacing: -1px;
}
.record-view :deep([data-records] > button) {
  transition:
    border-color 0.16s,
    box-shadow 0.16s;
  text-align: left;
}
.record-view :deep([data-records] > button:hover) {
  border-color: color-mix(in srgb, var(--accent) 45%, var(--line));
  box-shadow: 0 4px 16px #14354809;
  transform: none;
}
.record-view :deep([data-records] > [aria-pressed="true"]) {
  border-color: var(--accent);
  background: color-mix(in srgb, var(--accent) 4%, var(--card));
  box-shadow: inset 0 0 0 1px var(--accent);
}
.record-view :deep([data-records] > .overdue),
.record-view :deep([data-records] > .expired) {
  border-left: 3px solid rgb(var(--v-theme-error));
}
.record-view :deep(.children-card-icon) {
  background: var(--shade);
}
.record-view :deep(.registry-record) {
  display: flex;
  flex-direction: column;
  gap: 18px;
}
.record-view :deep(.registry-record.is-selected) {
  border-color: var(--accent);
  background: color-mix(in srgb, var(--accent) 3%, var(--card));
}
.record-view :deep(.registry-record > .tool-person) {
  padding: 0;
  border: 0;
  border-radius: 0;
  min-height: 56px;
  background: transparent;
  color: inherit;
}
.record-view :deep(.registry-record-actions) {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-top: auto;
  padding-top: 12px;
  border-top: 1px solid var(--line);
}
.record-view :deep(.registry-record-actions .v-btn) {
  font-size: 12px;
  min-height: 44px;
}
.record-view-list :deep([data-records] > .registry-record) {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  align-items: center;
  gap: 16px;
}
.record-view-list :deep(.registry-record-actions) {
  margin: 0;
  padding: 0 0 0 18px;
  border-top: 0;
  border-left: 1px solid var(--line);
}
@container (max-width: 500px) {
  .record-view-list :deep([data-records] > .registry-record) {
    grid-template-columns: minmax(0, 1fr);
  }
  .record-view-list :deep(.registry-record-actions) {
    border-left: 0;
    padding: 10px 0 0;
    border-top: 1px solid var(--line);
  }
}
.record-view-list :deep([data-records]) {
  grid-template-columns: minmax(0, 1fr);
  gap: 0;
  border: 1px solid var(--line);
  border-radius: 14px;
  overflow: hidden;
}
.record-view-list :deep([data-records] > *) {
  border: 0;
  border-bottom: 1px solid var(--line);
  border-radius: 0;
  box-shadow: none;
  padding: 20px;
}
.record-view-list :deep([data-records] > section) {
  display: grid;
  grid-template-columns: minmax(160px, 0.8fr) minmax(0, 1.5fr) minmax(
      150px,
      0.7fr
    );
  align-items: start;
  gap: 24px;
}
.record-view-list :deep([data-records] > :last-child) {
  border-bottom: 0;
}
.record-view-list :deep(.record-actions) {
  grid-column: 3;
  margin: 0;
  padding: 0 0 0 20px;
  border: 0;
  border-left: 1px solid var(--line);
}
.record-view-list :deep(.record-body) {
  grid-column: 2;
  gap: 6px;
}
.record-view-list :deep(.countdown-number strong) {
  font-size: 28px;
}
.record-view-list :deep([data-records] > [aria-pressed="true"]) {
  box-shadow: inset 3px 0 0 var(--accent);
}
.record-view-list :deep(.children-list > button) {
  display: grid;
  grid-template-columns: 44px minmax(0, 1fr) 16px;
  gap: 16px;
  align-items: center;
}
.record-view-list :deep(.children-card-copy) {
  display: flex;
  align-items: center;
  gap: 8px 24px;
  flex-wrap: wrap;
}
@container (max-width: 850px) {
  .record-view-list :deep([data-records] > section) {
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.4fr);
    gap: 14px 20px;
  }
  .record-view-list :deep(.record-actions) {
    grid-column: 1 / -1;
    padding: 12px 0 0;
    border: 0;
    border-top: 1px solid var(--line);
  }
}
@container (max-width: 500px) {
  .record-view-list :deep(.record-body) {
    grid-column: 1;
  }
  .record-view-list :deep([data-records] > section) {
    grid-template-columns: minmax(0, 1fr);
    gap: 12px;
    padding: 16px;
  }
  .record-view-list :deep(.children-card-copy) {
    display: grid;
    gap: 4px;
  }
}
@media (prefers-reduced-motion: reduce) {
  .record-view :deep([data-records] > button) {
    transition: none;
  }
}
@media (max-width: 959px) {
  .record-view-toolbar {
    padding: 2px;
    margin-bottom: 10px;
    border-radius: 10px;
  }
  .record-view-toolbar button {
    width: 44px;
    height: 44px;
    padding: 0;
    gap: 0;
  }
  .record-view-label {
    display: none;
  }
  .record-view :deep([data-records]) {
    gap: 10px;
  }
  .record-view :deep([data-records] > *) {
    padding: 14px;
    border-radius: 12px;
  }
  .record-view :deep([data-records] > section),
  .record-view :deep(.registry-record) {
    gap: 12px;
  }
  .record-view :deep(.record-heading h3) {
    font-size: 15px;
  }
  .record-view :deep(.record-body) {
    gap: 6px;
  }
  .record-view :deep(.record-actions) {
    padding-top: 10px;
    gap: 4px;
  }
  .record-view :deep(.record-actions .actions) {
    gap: 4px;
  }
  .record-view :deep(.record-actions .v-btn) {
    font-size: 12px;
    padding-inline: 8px;
  }
  .record-view-list :deep([data-records]) {
    gap: 0;
  }
  .record-view-list :deep([data-records] > *) {
    border-radius: 0;
  }
  .record-view :deep(.children-card-icon),
  .record-view :deep(.children-card-avatar) {
    width: 40px;
    height: 40px;
  }
  .record-view :deep(.children-list > button) {
    grid-template-columns: 40px minmax(0, 1fr) 16px;
    gap: 10px;
    min-height: 88px;
  }
}
/* Registry rows keep their actions beside the content at every width. */
.record-view-list :deep(.tool-record-list[data-records]) {
  gap: 8px;
  border: 0;
  border-radius: 0;
  overflow: visible;
}
.record-view :deep(.tool-record-list > .registry-record) {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  align-items: center;
  gap: 12px;
  padding: 12px;
  border: 1px solid var(--line);
  border-radius: 12px;
  box-shadow: none;
}
.record-view :deep(.tool-record-list > .registry-record.is-selected) {
  border-color: color-mix(in srgb, var(--accent) 35%, var(--line));
  background: color-mix(in srgb, var(--accent) 4%, var(--card));
}
.record-view :deep(.tool-record-list .registry-record-actions) {
  display: flex;
  flex-wrap: nowrap;
  align-items: center;
  gap: 4px;
  padding: 0;
  margin: 0;
  border: 0;
}
.record-view :deep(.tool-record-list .registry-record-actions .v-btn) {
  min-width: 44px;
  min-height: 44px;
  padding-inline: 10px;
  border-radius: 10px;
}
.record-view :deep(.registry-action-label) { margin-left: 6px; }
@container (max-width: 650px) {
  .record-view :deep(.tool-record-list .registry-action-label) { display: none; }
  .record-view :deep(.tool-record-list .registry-record-actions .v-btn) {
    width: 44px;
    padding: 0;
  }
  .record-view :deep(.tool-record-list > .registry-record) { gap: 6px; padding: 10px; }
  .record-view :deep(.tool-record-list .tool-person) {
    grid-template-columns: 34px minmax(0, 1fr);
    gap: 9px;
  }
  .record-view :deep(.tool-record-list .registry-record-arrow) { display: none; }
  .record-view :deep(.tool-record-list .registry-record-icon) { width: 34px; height: 34px; border-radius: 10px; }
  .record-view :deep(.tool-record-list .registry-record-copy) { gap: 3px; }
  .record-view :deep(.tool-record-list .registry-record-copy strong) { font-size: 14px; }
  .record-view :deep(.tool-record-list .registry-record-copy small) { font-size: 11px; }
}
</style>
