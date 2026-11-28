<template>
  <svg :class="['svg-icon', className]" :style="resolvedStyle" aria-hidden="true">
    <use :href="symbolId" :fill="color" />
  </svg>
</template>

<script setup lang="ts" name="SvgIcon">
import { computed, type CSSProperties } from "vue";

// 同时支持 Geeker 的 name 与若依的 iconClass，保留两套资源各自的命名空间。
const props = withDefaults(
  defineProps<{
    name?: string;
    iconClass?: string;
    prefix?: string;
    iconStyle?: CSSProperties;
    className?: string;
    color?: string;
  }>(),
  { prefix: "icon", className: "", color: "" }
);
const symbolId = computed(() => (props.iconClass ? `#icon-ruoyi-${props.iconClass}` : `#${props.prefix}-${props.name}`));
const resolvedStyle = computed(
  () => props.iconStyle || (props.iconClass ? { width: "1em", height: "1em" } : { width: "100px", height: "100px" })
);
</script>

<style scoped>
.svg-icon {
  display: inline-block;
  vertical-align: -2px;
  fill: currentColor;
}
</style>
