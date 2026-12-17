<script setup lang="ts">
import "./utilityMobile.css";
import { VDefaultsProvider } from "vuetify/components";
const defaults = {
  VTextField: { variant: "outlined", density: "compact", hideDetails: "auto" },
  VSelect: { variant: "outlined", density: "compact", hideDetails: "auto" },
};
</script>

<template>
  <v-defaults-provider :defaults="defaults">
    <div class="utility-toolbar"><slot /></div>
  </v-defaults-provider>
</template>

<style scoped>
.utility-toolbar {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-start;
  gap: 12px 16px;
  width: 100%;
  min-width: 0;
  margin: 4px 0 12px;
}
.utility-toolbar :deep(form),
.utility-toolbar :deep(.utility-toolbar-fields) {
  display: flex;
  flex: 1 1 420px;
  align-items: flex-start;
  flex-wrap: wrap;
  gap: 12px;
  margin: 0;
  min-width: 0;
}
.utility-toolbar :deep(.v-input) {
  flex: 1 1 170px;
  min-width: 0;
  margin: 0;
}
.utility-toolbar :deep(.v-text-field:first-child) {
  flex-basis: 240px;
}
.utility-toolbar :deep(.v-input *) {
  box-sizing: border-box;
}
.utility-toolbar :deep(.v-field) {
  min-height: 44px;
}
.utility-toolbar :deep(.v-btn) {
  min-height: 44px;
  margin: 0;
  flex-shrink: 0;
  white-space: normal;
  letter-spacing: 0;
}
.utility-toolbar :deep(.v-btn__content) {
  white-space: normal;
  text-align: center;
}
.utility-toolbar :deep(.actions) {
  display: flex;
  flex: 0 1 auto;
  align-items: center;
  flex-wrap: wrap;
  gap: 8px;
  margin: 0 0 0 auto;
}
.utility-toolbar :deep(.utility-toolbar-fields > .v-btn) {
  align-self: flex-start;
}
@media (max-width: 599px) {
  .utility-toolbar {
    gap: 12px;
  }
  .utility-toolbar :deep(form),
  .utility-toolbar :deep(.utility-toolbar-fields) {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    flex-basis: 100%;
    gap: 12px;
  }
  .utility-toolbar :deep(form > .v-text-field:first-child),
  .utility-toolbar :deep(.utility-toolbar-fields > .v-text-field:first-child) {
    grid-column: 1 / -1;
  }
  .utility-toolbar :deep(.actions) {
    flex-basis: 100%;
    margin: 0;
  }
  .utility-toolbar :deep(.actions > .v-btn) {
    flex: 1 1 130px;
  }
  .utility-toolbar :deep(> .v-input) {
    flex-basis: 100%;
  }
}
</style>
<style scoped>
@media (max-width: 959px) {
  .utility-toolbar {
    gap: 8px;
    margin: 0 0 8px;
  }
  .utility-toolbar :deep(form),
  .utility-toolbar :deep(.utility-toolbar-fields) {
    gap: 8px;
  }
  .utility-toolbar :deep(.actions) {
    gap: 6px;
  }
  .utility-toolbar :deep(.v-btn) {
    font-size: 12px;
    padding-inline: 10px;
  }
  .utility-toolbar :deep(.v-label) {
    font-size: 13px;
  }
}
</style>
