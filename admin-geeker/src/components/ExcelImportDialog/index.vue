<template>
  <el-dialog
    v-model="visible"
    :title="title"
    width="580px"
    draggable
    :destroy-on-close="true"
    append-to-body
    @close="handleClose"
  >
    <el-form class="drawer-multiColumn-form" label-width="100px" label-suffix=" :">
      <el-form-item v-if="templateUrl" label="模板下载"
        ><el-button type="primary" icon="Download" @click="handleDownloadTemplate">下载导入模板</el-button></el-form-item
      >
      <el-form-item label="文件上传">
        <el-upload
          ref="uploadRef"
          class="upload"
          :limit="1"
          accept=".xlsx,.xls"
          :headers="headers"
          :action="uploadUrl"
          :disabled="isUploading"
          :on-progress="handleProgress"
          :on-change="handleFileChange"
          :on-remove="handleFileRemove"
          :on-success="handleSuccess"
          :on-error="handleError"
          :auto-upload="false"
          drag
        >
          <el-icon class="el-icon--upload"><UploadFilled /></el-icon>
          <div class="el-upload__text">将文件拖到此处，或<em>点击上传</em></div>
          <template #tip><div class="el-upload__tip">仅支持 .xls、.xlsx 格式，请按模板填写后上传。</div></template>
        </el-upload>
      </el-form-item>
      <el-form-item label="覆盖更新"
        ><el-switch v-model="updateSupport" :disabled="isUploading" /><span class="import-update-tip">{{
          updateSupportLabel
        }}</span></el-form-item
      >
    </el-form>
    <template #footer
      ><el-button @click="visible = false">取消</el-button
      ><el-button type="primary" :loading="isUploading" @click="handleSubmit">确认导入</el-button></template
    >
  </el-dialog>
</template>

<script setup>
import { ref, computed, nextTick, getCurrentInstance } from "vue";

import { getToken } from "@/utils/auth";

const { proxy } = getCurrentInstance();

const props = defineProps({
  // 对话框标题
  title: {
    type: String,
    default: "数据导入"
  },
  // 对话框宽度
  width: {
    type: String,
    default: "400px"
  },
  // 上传接口地址（必传）
  action: {
    type: String,
    required: true
  },
  // 模板下载接口地址，不传则不显示下载模板链接
  templateAction: {
    type: String,
    default: ""
  },
  // 模板文件名前缀
  templateFileName: {
    type: String,
    default: "template"
  },
  // 覆盖更新勾选框的说明文字
  updateSupportLabel: {
    type: String,
    default: "是否更新已经存在的数据"
  }
});

const emit = defineEmits(["success"]);

const uploadRef = ref(null);
const visible = ref(false);
const selectedFile = ref(null);
const isUploading = ref(false);
const updateSupport = ref(false);
const headers = { Authorization: "Bearer " + getToken() };

const uploadUrl = computed(() => {
  return import.meta.env.VITE_API_URL + props.action + "?updateSupport=" + (updateSupport.value ? 1 : 0);
});

const templateUrl = computed(() => !!props.templateAction);

// 打开对话框（供父组件通过 ref 调用）
function open() {
  updateSupport.value = false;
  isUploading.value = false;
  visible.value = true;
  nextTick(() => {
    selectedFile.value = null;
    uploadRef.value?.clearFiles();
  });
}

// 关闭时清理
function handleClose() {
  isUploading.value = false;
  selectedFile.value = null;
  uploadRef.value?.clearFiles();
}

// 下载模板
function handleDownloadTemplate() {
  proxy.download(props.templateAction, {}, `${props.templateFileName}_${new Date().getTime()}.xlsx`);
}

// 上传进度
function handleProgress() {
  isUploading.value = true;
}

/** 文件选择处理 */
const handleFileChange = file => {
  selectedFile.value = file;
};

/** 文件删除处理 */
const handleFileRemove = () => {
  selectedFile.value = null;
};

// 上传成功
function handleSuccess(response) {
  if (Number(response.code) !== 200) {
    handleError(new Error(response.msg || "导入失败"));
    return;
  }
  visible.value = false;
  isUploading.value = false;
  selectedFile.value = null;
  uploadRef.value?.clearFiles();
  proxy.$alert(
    "<div style='overflow:auto;overflow-x:hidden;max-height:70vh;padding:10px 20px 0;'>" + response.msg + "</div>",
    "导入结果",
    { dangerouslyUseHTMLString: true }
  );
  emit("success");
}

/** 上传失败时允许用户重新选择和重试，保留后端错误提示。 */
function handleError(error) {
  isUploading.value = false;
  proxy.$modal.msgError(error.message || "上传失败，请稍后重试");
}

// 提交上传
function handleSubmit() {
  const file = selectedFile.value;
  if (!file || file.length === 0 || (!file.name.toLowerCase().endsWith(".xls") && !file.name.toLowerCase().endsWith(".xlsx"))) {
    proxy.$modal.msgError("请选择后缀为 “xls”或“xlsx”的文件。");
    return;
  }
  uploadRef.value.submit();
}

defineExpose({ open });
</script>

<style scoped>
.import-update-tip {
  margin-left: 12px;
  font-size: 12px;
  color: var(--el-text-color-secondary);
}
</style>
