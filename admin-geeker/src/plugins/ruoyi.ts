import type { App } from "vue";

import { getConfigKey } from "@/api/system/config";
import DictTag from "@/components/DictTag/index.vue";
import Editor from "@/components/Editor/index.vue";
import FileUpload from "@/components/FileUpload/index.vue";
import ImagePreview from "@/components/ImagePreview/index.vue";
import ImageUpload from "@/components/ImageUpload/index.vue";
import Pagination from "@/components/Pagination/index.vue";
import SvgIcon from "@/components/SvgIcon/index.vue";
import { useDict } from "@/utils/dict";
import { addDateRange, auth } from "@/utils/ruoyi";
import { handleTree, parseTime, resetForm, selectDictLabel, selectDictLabels } from "@/utils/ruoyi-helpers";
import { download } from "@/utils/request";

import cache from "./cache";
import downloadPlugin from "./download";
import modal from "./modal";
import tab from "./tab";

/** 注册若依业务页依赖的组件与工具，应用布局和状态仍由 Geeker 管理。 */
export default function installRuoYi(app: App) {
  Object.entries({ DictTag, Editor, FileUpload, ImagePreview, ImageUpload, Pagination, SvgIcon }).forEach(([name, component]) => {
    app.component(name, component);
  });
  Object.assign(app.config.globalProperties, {
    useDict,
    download,
    getConfigKey,
    parseTime,
    resetForm,
    handleTree,
    addDateRange,
    selectDictLabel,
    selectDictLabels,
    $modal: modal,
    $tab: tab,
    $cache: cache,
    $download: downloadPlugin,
    $auth: { ...auth, hasPermiOr: auth.hasPermiOr, hasRoleOr: auth.hasRoleOr }
  });
}
