import request from "@/utils/request";

/** 查询小程序用户列表 */
export function listMpUser(query) {
  return request({
    url: "/mp/user/list",
    method: "get",
    params: query
  });
}

/** 查询小程序用户详情 */
export function getMpUser(mpUserId) {
  return request({
    url: "/mp/user/" + mpUserId,
    method: "get"
  });
}

/** 修改小程序用户 */
export function updateMpUser(data) {
  return request({
    url: "/mp/user",
    method: "put",
    data: data
  });
}

/** 删除小程序用户 */
export function delMpUser(mpUserId) {
  return request({
    url: "/mp/user/" + mpUserId,
    method: "delete"
  });
}

/** 修改小程序用户状态 */
export function changeMpUserStatus(mpUserId, status) {
  return request({
    url: "/mp/user/changeStatus",
    method: "put",
    data: { mpUserId, status }
  });
}
