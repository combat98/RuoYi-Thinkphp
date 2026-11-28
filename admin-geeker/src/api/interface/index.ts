// 请求响应参数（不包含data）
export interface Result {
  code: number | string;
  msg: string;
}

// 请求响应参数（包含data及若依扩展字段）
export interface ResultData<T = any> extends Result {
  data: T;
  rows?: any[];
  total?: number;
  token?: string;
  user?: any;
  roles?: string[];
  permissions?: string[];
}

// 分页响应参数（兼容 RuoYi 的 rows 与 Geeker 的 list）
export interface ResPage<T> {
  list?: T[];
  rows?: T[];
  pageNum?: number;
  pageSize?: number;
  total: number;
}

// 分页请求参数
export interface ReqPage {
  pageNum: number;
  pageSize: number;
}

// 文件上传模块
export namespace Upload {
  export interface ResFileUrl {
    fileUrl: string;
    url?: string;
    fileName?: string;
    newFileName?: string;
    originalFilename?: string;
  }
}

// 登录模块（适配 RuoYi 认证）
export namespace Login {
  export interface ReqLoginForm {
    username: string;
    password: string;
    code?: string;
    uuid?: string;
    rememberMe?: boolean;
  }
  export interface ResLogin {
    token?: string;
    access_token?: string;
  }
  export interface ResCaptcha {
    captchaEnabled: boolean;
    uuid: string;
    img: string;
  }
  export interface ResUserInfo {
    user: {
      userId: number | string;
      userName: string;
      nickName: string;
      avatar: string;
      email?: string;
      phonenumber?: string;
      sex?: string;
      dept?: any;
      roles?: any[];
      [key: string]: any;
    };
    roles: string[];
    permissions: string[];
  }
  export interface ResAuthButtons {
    [key: string]: string[];
  }
}

// 用户管理模块
export namespace User {
  export interface ReqUserParams extends ReqPage {
    username: string;
    gender: number;
    idCard: string;
    email: string;
    address: string;
    createTime: string[];
    status: number;
  }
  export interface ResUserList {
    id: string;
    username: string;
    gender: number;
    user: { detail: { age: number } };
    idCard: string;
    email: string;
    address: string;
    createTime: string;
    status: number;
    avatar: string;
    photo: any[];
    children?: ResUserList[];
  }
  export interface ResStatus {
    userLabel: string;
    userValue: number;
  }
  export interface ResGender {
    genderLabel: string;
    genderValue: number;
  }
  export interface ResDepartment {
    id: string;
    name: string;
    children?: ResDepartment[];
  }
  export interface ResRole {
    id: string;
    name: string;
    children?: ResDepartment[];
  }
}
