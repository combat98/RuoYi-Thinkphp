<template>
  <div class="icon-body">
    <el-input
      v-model="iconName"
      class="icon-search"
      clearable
      placeholder="请输入图标名称"
      @clear="filterIcons"
      @input="filterIcons"
    />
    <div class="icon-list">
      <div class="list-container">
        <div
          v-for="item in iconList"
          :key="item"
          class="icon-item-wrapper"
          @click="selectedIcon(item)"
        >
          <div :class="['icon-item', { active: activeIcon === item }]">
            <el-icon class="icon">
              <component :is="icons[item]" />
            </el-icon>
            <span>{{ item }}</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import * as Icons from "@element-plus/icons-vue";
import { ref } from "vue";

// Geeker 自带：Element Plus Icons，不再使用若依 SVG 清单
const icons = Icons;
const allNames = Object.keys(Icons).sort((a, b) => a.localeCompare(b));

defineProps({
  activeIcon: {
    type: String
  }
});

const iconName = ref("");
const iconList = ref([...allNames]);
const emit = defineEmits(["selected"]);

function filterIcons() {
  const keyword = (iconName.value || "").trim().toLowerCase();
  iconList.value = keyword
    ? allNames.filter(name => name.toLowerCase().includes(keyword))
    : [...allNames];
}

function selectedIcon(name) {
  emit("selected", name);
  document.body.click();
}

function reset() {
  iconName.value = "";
  iconList.value = [...allNames];
}

defineExpose({
  reset
});
</script>

<style lang="scss" scoped>
.icon-body {
  width: 100%;
  padding: 10px;
  .icon-search {
    position: relative;
    margin-bottom: 5px;
  }
  .icon-list {
    height: 200px;
    overflow: auto;
    .list-container {
      display: flex;
      flex-wrap: wrap;
      .icon-item-wrapper {
        display: flex;
        width: calc(100% / 3);
        height: 25px;
        line-height: 25px;
        cursor: pointer;
        .icon-item {
          display: flex;
          align-items: center;
          max-width: 100%;
          height: 100%;
          padding: 0 5px;
          &:hover {
            background: #ececec;
            border-radius: 5px;
          }
          .icon {
            flex-shrink: 0;
            font-size: 16px;
          }
          span {
            display: inline-block;
            padding-left: 4px;
            overflow: hidden;
            text-overflow: ellipsis;
            vertical-align: -0.15em;
            white-space: nowrap;
          }
        }
        .icon-item.active {
          background: #ececec;
          border-radius: 5px;
        }
      }
    }
  }
}
</style>
