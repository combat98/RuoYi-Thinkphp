<template>
  <div class="geeker-form-builder card">
    <div class="left-board">
      <div class="logo-wrapper">
        <div class="logo"><img :src="logo" alt="logo" /> 表单构建</div>
      </div>
      <el-scrollbar class="left-scrollbar">
        <div class="components-list">
          <div class="components-title"><svg-icon icon-class="component" />输入型组件</div>
          <draggable
            class="components-draggable"
            :list="inputComponents"
            :group="{ name: 'componentsGroup', pull: 'clone', put: false }"
            :clone="cloneComponent"
            draggable=".components-item"
            :sort="false"
            @end="onEnd"
            item-key="label"
          >
            <template #item="{ element, index }">
              <div :key="index" class="components-item" @click="addComponent(element)">
                <div class="components-body">
                  <svg-icon :icon-class="element.tagIcon" />
                  {{ element.label }}
                </div>
              </div>
            </template>
          </draggable>
          <div class="components-title"><svg-icon icon-class="component" />选择型组件</div>
          <draggable
            class="components-draggable"
            :list="selectComponents"
            :group="{ name: 'componentsGroup', pull: 'clone', put: false }"
            :clone="cloneComponent"
            draggable=".components-item"
            :sort="false"
            @end="onEnd"
            item-key="label"
          >
            <template #item="{ element, index }">
              <div :key="index" class="components-item" @click="addComponent(element)">
                <div class="components-body">
                  <svg-icon :icon-class="element.tagIcon" />
                  {{ element.label }}
                </div>
              </div>
            </template>
          </draggable>
          <div class="components-title"><svg-icon icon-class="component" /> 布局型组件</div>
          <draggable
            class="components-draggable"
            :list="layoutComponents"
            :group="{ name: 'componentsGroup', pull: 'clone', put: false }"
            :clone="cloneComponent"
            draggable=".components-item"
            :sort="false"
            @end="onEnd"
            item-key="label"
          >
            <template #item="{ element, index }">
              <div :key="index" class="components-item" @click="addComponent(element)">
                <div class="components-body">
                  <svg-icon :icon-class="element.tagIcon" />
                  {{ element.label }}
                </div>
              </div>
            </template>
          </draggable>
        </div>
      </el-scrollbar>
    </div>
    <div class="center-board">
      <div class="action-bar">
        <el-button icon="Download" type="primary" text @click="download"> 导出vue文件 </el-button>
        <el-button class="copy-btn-main" icon="DocumentCopy" type="primary" text @click="copy"> 复制代码 </el-button>
        <el-button class="delete-btn" icon="Delete" text @click="empty" type="danger"> 清空 </el-button>
      </div>
      <el-scrollbar class="center-scrollbar">
        <el-row class="center-board-row" :gutter="formConf.gutter">
          <el-form
            label-suffix=" :"
            :size="formConf.size"
            :label-position="formConf.labelPosition"
            :disabled="formConf.disabled"
            :label-width="formConf.labelWidth + 'px'"
          >
            <draggable class="drawing-board" :list="drawingList" :animation="340" group="componentsGroup" item-key="label">
              <template #item="{ element, index }">
                <draggable-item
                  :key="element.renderKey"
                  :drawing-list="drawingList"
                  v-model:element="drawingList[index]"
                  :index="index"
                  :active-id="activeId"
                  v-model:form-conf="formConf"
                  @active-item="activeFormItem"
                  @copy-item="drawingItemCopy"
                  @delete-item="drawingItemDelete"
                />
              </template>
            </draggable>
            <div v-show="!drawingList.length" class="empty-info">从左侧拖入或点选组件进行表单设计</div>
          </el-form>
        </el-row>
      </el-scrollbar>
    </div>
    <right-panel
      v-model:active-data="activeData"
      v-model:form-conf="formConf"
      :show-field="!!drawingList.length"
      @tag-change="tagChange"
    />

    <code-type-dialog v-model="dialogVisible" title="选择生成类型" :show-file-name="showFileName" @confirm="generate" />
    <input id="copyNode" type="hidden" />
  </div>
</template>

<script setup>
import { ref, onUnmounted, nextTick, getCurrentInstance } from "vue";

import draggable from "vuedraggable/dist/vuedraggable.common";
import ClipboardJS from "clipboard";
import beautifier from "js-beautify";
import logo from "@/assets/images/logo.svg";
import { inputComponents, selectComponents, layoutComponents, formConf as formConfData } from "@/utils/generator/config";
import { beautifierConf } from "@/utils/generator-helpers";
import { drawingDefaultValue, initDrawingDefaultValue, cleanDrawingDefaultValue } from "@/utils/generator/drawingDefault";
import { makeUpHtml, vueTemplate, vueScript, cssStyle } from "@/utils/generator/html";
import { makeUpJs } from "@/utils/generator/js";
import { makeUpCss } from "@/utils/generator/css";
import Download from "@/plugins/download";
import { ElNotification } from "element-plus";
import DraggableItem from "./DraggableItem.vue";
import RightPanel from "./RightPanel.vue";
import CodeTypeDialog from "./CodeTypeDialog.vue";
import { onMounted, watch } from "vue";

initDrawingDefaultValue();

const drawingList = ref(drawingDefaultValue);
const { proxy } = getCurrentInstance();
const dialogVisible = ref(false);
const showFileName = ref(false);
const operationType = ref("");
const idGlobal = ref(100);
const activeData = ref(drawingDefaultValue[0]);
const activeId = ref(drawingDefaultValue[0].formId);
const generateConf = ref(null);
const formData = ref({});
const formConf = ref(formConfData);
let oldActiveId;
let tempActiveData;

function activeFormItem(element) {
  activeData.value = element;
  activeId.value = element.formId;
}
function copy() {
  dialogVisible.value = true;
  showFileName.value = false;
  operationType.value = "copy";
}
function download() {
  dialogVisible.value = true;
  showFileName.value = true;
  operationType.value = "download";
}
function empty() {
  proxy.$modal.confirm("确定要清空所有组件吗？", "提示", { type: "warning" }).then(() => {
    idGlobal.value = 100;
    drawingList.value = [];
    cleanDrawingDefaultValue();
  });
}

function onEnd(obj) {
  if (obj.from !== obj.to) {
    activeData.value = tempActiveData;
    activeId.value = idGlobal.value;
  }
}

function addComponent(item) {
  const clone = cloneComponent(item);
  drawingList.value.push(clone);
  activeFormItem(clone);
}

function cloneComponent(origin) {
  const clone = JSON.parse(JSON.stringify(origin));
  clone.formId = ++idGlobal.value;
  clone.span = formConf.value.span;
  clone.renderKey = +new Date(); // 改变renderKey后可以实现强制更新组件
  if (!clone.layout) clone.layout = "colFormItem";
  if (clone.layout === "colFormItem") {
    clone.vModel = `field${idGlobal.value}`;
    if (clone.placeholder !== undefined) {
      clone.placeholder += clone.label;
    }
    tempActiveData = clone;
  } else if (clone.layout === "rowFormItem") {
    delete clone.label;
    clone.componentName = `row${idGlobal.value}`;
    clone.gutter = formConf.value.gutter;
    tempActiveData = clone;
  }
  return tempActiveData;
}

function drawingItemCopy(item, parent) {
  let clone = JSON.parse(JSON.stringify(item));
  clone = createIdAndKey(clone);
  parent.push(clone);
  activeFormItem(clone);
}

function createIdAndKey(item) {
  item.formId = ++idGlobal.value;
  item.renderKey = +new Date();
  if (item.layout === "colFormItem") {
    item.vModel = `field${idGlobal.value}`;
  } else if (item.layout === "rowFormItem") {
    item.componentName = `row${idGlobal.value}`;
  }
  if (Array.isArray(item.children)) {
    item.children = item.children.map(childItem => createIdAndKey(childItem));
  }
  return item;
}

function drawingItemDelete(index, parent) {
  parent.splice(index, 1);
  nextTick(() => {
    const len = drawingList.value.length;
    if (len) {
      activeFormItem(drawingList.value[len - 1]);
    }
  });
}

function tagChange(newTag) {
  newTag = cloneComponent(newTag);
  newTag.vModel = activeData.value.vModel;
  newTag.formId = activeId.value;
  newTag.span = activeData.value.span;
  delete activeData.value.tag;
  delete activeData.value.tagIcon;
  delete activeData.value.document;
  Object.keys(newTag).forEach(key => {
    if (activeData.value[key] !== undefined && typeof activeData.value[key] === typeof newTag[key]) {
      newTag[key] = activeData.value[key];
    }
  });
  activeData.value = newTag;
  updateDrawingList(newTag, drawingList.value);
}

function updateDrawingList(newTag, list) {
  const index = list.findIndex(item => item.formId === activeId.value);
  if (index > -1) {
    list.splice(index, 1, newTag);
  } else {
    list.forEach(item => {
      if (Array.isArray(item.children)) updateDrawingList(newTag, item.children);
    });
  }
}
function generate(data) {
  generateConf.value = data;
  nextTick(() => {
    switch (operationType.value) {
      case "copy":
        execCopy(data);
        break;
      case "download":
        execDownload(data);
        break;
      default:
        break;
    }
  });
}

function execDownload(data) {
  const codeStr = generateCode();
  const blob = new Blob([codeStr], { type: "text/plain;charset=utf-8" });
  Download.saveAs(blob, data.fileName);
}

function execCopy() {
  document.getElementById("copyNode").click();
}
function AssembleFormData() {
  formData.value = { fields: JSON.parse(JSON.stringify(drawingList.value)), ...formConf.value };
}
function generateCode() {
  const { type } = generateConf.value;
  AssembleFormData();
  const script = vueScript(makeUpJs(formData.value, type));
  const html = vueTemplate(makeUpHtml(formData.value, type));
  const css = cssStyle(makeUpCss(formData.value));
  return beautifier.html(html + script + css, beautifierConf.html);
}
watch(
  () => activeData.value.label,
  (val, oldVal) => {
    if (activeData.value.placeholder === undefined || !activeData.value.tag || oldActiveId !== activeId.value) {
      return;
    }
    activeData.value.placeholder = activeData.value.placeholder.replace(oldVal, "") + val;
  }
);
watch(
  activeId,
  val => {
    oldActiveId = val;
  },
  { immediate: true }
);

let clipboard = null;
onMounted(() => {
  clipboard = new ClipboardJS("#copyNode", {
    text: () => {
      const codeStr = generateCode();
      ElNotification({ title: "成功", message: "代码已复制到剪切板，可粘贴。", type: "success" });
      return codeStr;
    }
  });
  clipboard.on("error", () => {
    proxy.$modal.msgError("代码复制失败");
  });
});
onUnmounted(() => {
  clipboard.destroy();
});
</script>

<style lang="scss">
.geeker-form-builder {
  position: relative;
  width: 100%;
  height: 100%;
  padding: 0;
  overflow: hidden;
  background-color: var(--el-bg-color-overlay);
  .left-board {
    position: absolute;
    top: 0;
    left: 0;
    width: 260px;
    height: 100%;
    .logo-wrapper {
      position: relative;
      box-sizing: border-box;
      height: 42px;
      border-bottom: 1px solid var(--el-border-color-extra-light);
      .logo {
        position: absolute;
        top: 6px;
        left: 12px;
        font-size: 17px;
        font-weight: 600;
        line-height: 30px;
        color: var(--el-color-primary);
        white-space: nowrap;
        > img {
          width: 30px;
          height: 30px;
          vertical-align: top;
        }
        .github {
          display: inline-block;
          margin-left: 15px;
          vertical-align: sub;
          > img {
            height: 22px;
          }
        }
      }
    }
    .left-scrollbar {
      .el-scrollbar__wrap {
        box-sizing: border-box;
        margin-bottom: 0 !important;
        overflow-x: hidden !important;
        .components-list {
          box-sizing: border-box;
          height: 100%;
          padding: 8px;
          .components-title {
            // color: #222;
            margin: 6px 2px;
            font-size: 14px;
            .svg-icon {
              margin-right: 5px;

              // color: #666;
              font-size: 18px;
            }
          }
          .components-draggable {
            padding-bottom: 20px;
            .components-item {
              display: inline-block;
              width: 48%;
              margin: 1%;
              transition: transform 0ms !important;
              .components-body {
                padding: 8px 10px;
                font-size: 12px;
                cursor: move;
                background: var(--el-border-color-extra-light);
                border: 1px dashed var(--el-border-color-extra-light);
                border-radius: 3px;
                .svg-icon {
                  margin-right: 5px;

                  // color: var(--el-text-color-secondary);
                  font-size: 15px;
                }
                &:hover {
                  color: var(--el-color-primary);
                  border: 1px dashed var(--el-color-primary);
                  .svg-icon {
                    color: var(--el-color-primary);
                  }
                }
              }
            }
          }
        }
      }
    }
  }
  .center-board {
    box-sizing: border-box;
    width: auto;
    height: 100%;
    margin: 0 350px 0 260px;
    .action-bar {
      position: relative;
      box-sizing: border-box;
      display: flex;
      align-items: center;
      justify-content: flex-end;
      height: 42px;
      padding: 0 15px;
      border: 1px solid var(--el-border-color-extra-light);
      border-top: none;
      border-left: none;
      u .delete-btn {
        color: var(--el-color-danger);
      }
    }
    .center-scrollbar {
      box-sizing: border-box;
      height: calc(100vh - 50px - 40px - 42px);
      overflow: hidden;
      border-right: 1px solid var(--el-border-color-extra-light);
      border-left: 1px solid var(--el-border-color-extra-light);
      .el-scrollbar__view {
        overflow-x: hidden;
      }
      .center-board-row {
        box-sizing: border-box;
        padding: 12px 12px 15px;
        & > .el-form {
          flex: 1;

          // 69 = 12+15+42
          height: calc(100vh - 50px - 40px - 69px);
          .drawing-board {
            position: relative;
            height: 100%;
            .components-body {
              padding: 0;
              margin: 0;
              font-size: 0;
            }
            .sortable-ghost {
              position: relative;
              display: block;
              overflow: hidden;
              &::before {
                position: absolute;
                top: 0;
                right: 0;
                left: 0;
                z-index: 2;
                height: 3px;
                content: " ";
                background: var(--el-color-primary);
              }
            }
            .components-item.sortable-ghost {
              width: 100%;
              height: 60px;
              background: var(--el-border-color-extra-light);
            }
            .active-from-item {
              & > .el-form-item {
                background: var(--el-border-color-extra-light);
                border-radius: 6px;
              }
              & > .drawing-item-copy,
              & > .drawing-item-delete {
                display: initial;
              }
              & > .component-name {
                color: var(--el-color-primary);
              }
              .el-input__wrapper {
                box-shadow: 0 0 0 1px var(--el-input-hover-border-color) inset;
              }
            }
            .el-form-item {
              margin-bottom: 15px;
            }
          }
          .drawing-item {
            position: relative;
            cursor: move;
            &.unfocus-bordered:not(.activeFromItem) > div:first-child {
              border: 1px dashed var(--el-border-color);
            }
            .el-form-item {
              padding: 12px 10px;
            }
          }
          .drawing-row-item {
            position: relative;
            box-sizing: border-box;
            padding: 0 2px;
            margin-bottom: 15px;
            cursor: move;
            border: 1px dashed var(--el-border-color);
            border-radius: 3px;
            .drawing-row-item {
              margin-bottom: 2px;
            }
            .el-col {
              margin-top: 22px;
            }
            .el-form-item {
              margin-bottom: 0;
            }
            .drag-wrapper {
              display: flex;
              flex: 1;
              flex-wrap: wrap;
              min-height: 80px;
            }
            &.active-from-item {
              border: 1px dashed var(--el-color-primary);
            }
            .component-name {
              position: absolute;
              top: 0;
              left: 0;
              display: inline-block;
              padding: 0 6px;
              font-size: 12px;
              color: var(--el-text-color-placeholder);
            }
          }
          .drawing-item,
          .drawing-row-item {
            &:hover {
              & > .el-form-item {
                background: var(--el-border-color-extra-light);
                border-radius: 6px;
              }
              & > .drawing-item-copy,
              & > .drawing-item-delete {
                display: initial;
              }
            }
            & > .drawing-item-copy,
            & > .drawing-item-delete {
              position: absolute;
              top: -10px;
              z-index: 1;
              display: none;
              width: 22px;
              height: 22px;
              font-size: 12px;
              line-height: 22px;
              text-align: center;
              cursor: pointer;
              border: 1px solid;
              border-radius: 50%;
            }
            & > .drawing-item-copy {
              right: 56px;
              color: var(--el-color-primary);
              background: var(--el-bg-color);
              border-color: var(--el-color-primary);
              &:hover {
                color: var(--el-bg-color);
                background: var(--el-color-primary);
              }
            }
            & > .drawing-item-delete {
              right: 24px;
              color: var(--el-color-danger);
              background: var(--el-bg-color);
              border-color: var(--el-color-danger);
              &:hover {
                color: var(--el-bg-color);
                background: var(--el-color-danger);
              }
            }
          }
          .empty-info {
            position: absolute;
            top: 46%;
            right: 0;
            left: 0;
            font-size: 18px;
            color: var(--el-color-primary-light-5);
            text-align: center;
            letter-spacing: 4px;
          }
        }
      }
    }
  }
}
</style>
