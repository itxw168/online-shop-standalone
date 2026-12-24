import { requestClient } from '#/api/request';

export namespace BusinessApi {
  export interface DashboardStats {
    categoryCount: number;
    cfAnalyticsAllowed?: boolean;
    income: number;
    orderCount: number;
    pendingSubmissions: number;
    pendingVerify: number;
    productCount: number;
    serviceCount: number;
    siteSubtitle: string;
    siteTitle: string;
  }

  export interface CfAnalyticsDisplayGroup {
    desc?: string;
    items: Record<string, string>;
    label: string;
  }

  export interface CfAnalyticsDisplay {
    groups: Record<string, boolean>;
    items: Record<string, boolean>;
  }

  export interface CfAnalyticsConfig {
    account_id: string;
    api_token_configured: boolean;
    api_token_masked: string;
    cache_minutes: number;
    display?: CfAnalyticsDisplay;
    display_schema?: Record<string, CfAnalyticsDisplayGroup>;
    enabled: boolean;
    site_host: string;
    site_tag: string;
    updated_at?: string;
    zone_id: string;
    [key: string]: any;
  }

  export interface CfAnalyticsSavedConfig {
    account_id: string;
    api_token_configured: boolean;
    api_token_masked: string;
    cache_minutes: number;
    display?: CfAnalyticsDisplay;
    display_schema?: Record<string, CfAnalyticsDisplayGroup>;
    enabled: boolean;
    message?: string;
    site_host: string;
    site_tag: string;
    updated_at?: string;
    zone_id: string;
    [key: string]: any;
  }

  export interface CfAnalyticsDay {
    bytes: number;
    date: string;
    label: string;
    page_views: number;
    requests: number;
    web_visits: number;
    zone_visits: number;
  }

  export interface CfAnalyticsTopPage {
    code?: string;
    count: number;
    key: string;
    path?: string;
    visits: number;
  }

  export interface CfAnalyticsRankItem {
    bytes?: number;
    count: number;
    key: string;
    visits?: number;
  }

  export interface CfAnalyticsPerformance {
    connection_time?: null | number;
    dns_time?: null | number;
    load_event_time?: null | number;
    page_load_time?: null | number;
    request_time?: null | number;
    response_time?: null | number;
    samples?: number;
    tls_time?: null | number;
    [key: string]: any;
  }

  export interface CfAnalyticsSecurity {
    actions: CfAnalyticsRankItem[];
    available: boolean;
    countries: CfAnalyticsRankItem[];
    ips: CfAnalyticsRankItem[];
    message: string;
    sample_count: number;
  }

  export interface CfAnalyticsData {
    browsers: CfAnalyticsRankItem[];
    cached: boolean;
    cache_status: CfAnalyticsRankItem[];
    client_ips: CfAnalyticsRankItem[];
    colos: CfAnalyticsRankItem[];
    configured: boolean;
    countries: CfAnalyticsRankItem[];
    days: CfAnalyticsDay[];
    devices: CfAnalyticsRankItem[];
    display?: CfAnalyticsDisplay;
    display_schema?: Record<string, CfAnalyticsDisplayGroup>;
    dns: {
      queries: CfAnalyticsRankItem[];
      rcodes: CfAnalyticsRankItem[];
      sources: CfAnalyticsRankItem[];
      types: CfAnalyticsRankItem[];
    };
    dns_error: string;
    dns_ok: boolean;
    enabled: boolean;
    fetched_at: string;
    hosts: CfAnalyticsRankItem[];
    http_versions: CfAnalyticsRankItem[];
    message: string;
    origin_status: CfAnalyticsRankItem[];
    os: CfAnalyticsRankItem[];
    paths: CfAnalyticsRankItem[];
    performance: CfAnalyticsPerformance;
    performance_error: string;
    performance_ok: boolean;
    range: number;
    referrers: CfAnalyticsRankItem[];
    rum_configured: boolean;
    rum_error: string;
    rum_ok: boolean;
    security: CfAnalyticsSecurity;
    status_codes: CfAnalyticsRankItem[];
    summary: {
      bytes: number;
      cache_hit_rate: number;
      error_5xx_count: number;
      error_5xx_rate: number;
      page_views: number;
      requests: number;
      web_visits: number;
      zone_visits: number;
    };
    today: {
      bytes: number;
      date: string;
      page_views: number;
      requests: number;
      web_visits: number;
      zone_visits: number;
    };
    top_pages: CfAnalyticsTopPage[];
    top_source: string;
    updated_at: string;
    user_agents: CfAnalyticsRankItem[];
    visitor_countries: CfAnalyticsRankItem[];
    visitor_paths: CfAnalyticsRankItem[];
    warning: string;
    zone_error: string;
    zone_ok: boolean;
    [key: string]: any;
  }

  export interface CfAnalyticsTestResult {
    message: string;
    ok: boolean;
    rum_configured?: boolean;
    rum_error?: string;
    rum_ok?: boolean;
    token_ok: boolean;
    zone_error?: string;
    zone_ok?: boolean;
    [key: string]: any;
  }

  export interface FriendLink {
    name: string;
    sort_order?: null | number;
    url: string;
    [key: string]: any;
  }

  export interface HomeSearchTab {
    enabled: boolean | number;
    icon?: string;
    icon_url?: string;
    key: string;
    name: string;
    placeholder: string;
    sort_order?: null | number;
    token?: string;
    type: 'engine' | 'local' | 'pansou';
    url: string;
    [key: string]: any;
  }

  export interface HomeModuleCard {
    description: string;
    key: string;
    name: string;
    sort_order?: null | number;
    [key: string]: any;
  }

  export interface HomeQuickAccess {
    enabled: boolean | number;
    folder: string;
    key: string;
    sort_order?: null | number;
    title: string;
    type: 'link' | 'page';
    url: string;
    [key: string]: any;
  }

  export interface QuickFile {
    mtime?: string;
    name: string;
    size: number;
    url?: string;
    [key: string]: any;
  }

  export interface HomeBranding {
    app_name: string;
    avatar_url: string;
    favicon_url: string;
    login_image_url: string;
    login_panel_desc: string;
    login_panel_title: string;
    login_subtitle: string;
    login_title: string;
    logo_url: string;
    updated_at?: string;
    [key: string]: any;
  }

  export interface HomeFooter {
    footer_info: string;
    footer_mode: 'footer' | 'stats';
    show_datetime: boolean;
    show_ip: boolean;
    show_latency: boolean;
    show_visits: boolean;
  }

  export interface HomeConfig {
    branding?: HomeBranding;
    footer_info?: string;
    footer_mode?: 'footer' | 'stats';
    friend_links: FriendLink[];
    intro: string;
    modules: HomeModuleCard[];
    quick_access: HomeQuickAccess[];
    search_default: string;
    search_enabled: boolean | number;
    search_tabs: HomeSearchTab[];
    show_datetime?: boolean | number;
    show_ip?: boolean | number;
    show_latency?: boolean | number;
    show_visits?: boolean | number;
    subtitle: string;
    theme?: string;
    title: string;
    [key: string]: any;
  }

  export interface HomeNoticeItem {
    content: string;
    created_at: string;
    id: string;
    published_at: string;
    status: 'draft' | 'published' | 'revoked';
    subtitle: string;
    summary: string;
    title: string;
    updated_at: string;
    version: string;
    [key: string]: any;
  }

  export interface HomeNotice {
    item?: HomeNoticeItem | null;
    items: HomeNoticeItem[];
    updated_at: string;
    [key: string]: any;
  }

  export interface HomeNoticeSavePayload {
    action: 'delete' | 'publish' | 'revoke' | 'save';
    content?: string;
    id?: string;
    subtitle?: string;
    summary?: string;
    title?: string;
  }

  export interface ServiceItem {
    desc: string;
    name: string;
    price: string;
    price_tip: string;
    slogan: string;
    sort_order: null | number;
    [key: string]: any;
  }

  export interface ServicesConfig {
    default_price_tip: string;
    default_slogan: string;
    page_subtitle: string;
    page_title: string;
    search_placeholder: string;
    services: ServiceItem[];
    [key: string]: any;
  }
}

/* ====================== 仪表盘 / 首页 / 服务 ====================== */
export async function getDashboardStatsApi() {
  return requestClient.get<BusinessApi.DashboardStats>('/dashboard/stats');
}

export async function getCfAnalyticsConfigApi() {
  return requestClient.get<BusinessApi.CfAnalyticsConfig>('/cf/config');
}

export async function saveCfAnalyticsConfigApi(data: Record<string, any>) {
  return requestClient.put<BusinessApi.CfAnalyticsSavedConfig>('/cf/config', data);
}

export async function testCfAnalyticsApi() {
  return requestClient.post<BusinessApi.CfAnalyticsTestResult>('/cf/test', undefined, {
    timeout: 60_000,
  });
}

export async function getCfAnalyticsApi(params?: {
  force?: number;
  range?: number;
}) {
  return requestClient.get<BusinessApi.CfAnalyticsData>('/cf/analytics', {
    params,
    timeout: 60_000,
  });
}

export async function getHomeConfigApi() {
  return requestClient.get<BusinessApi.HomeConfig>('/home/config');
}

export async function saveHomeConfigApi(data: BusinessApi.HomeConfig) {
  return requestClient.put<BusinessApi.HomeConfig>('/home/config', data);
}

export async function getHomeNoticeApi() {
  return requestClient.get<BusinessApi.HomeNotice>('/home/notice');
}

export async function saveHomeNoticeApi(
  data: BusinessApi.HomeNoticeSavePayload,
) {
  return requestClient.put<BusinessApi.HomeNotice>('/home/notice', data);
}

export async function getQuickFilesApi(folder: string) {
  return requestClient.get<{
    exists: boolean;
    files: BusinessApi.QuickFile[];
    folder: string;
  }>('/quick/files', { params: { folder } });
}

export async function uploadQuickFileApi(data: {
  content: string;
  filename: string;
  folder: string;
}) {
  return requestClient.post<Record<string, any>>('/quick/upload', data);
}

export async function deleteQuickFileApi(data: {
  filename: string;
  folder: string;
}) {
  return requestClient.post<Record<string, any>>('/quick/file/delete', data);
}

export async function renameQuickFolderApi(data: {
  new_folder: string;
  old_folder: string;
}) {
  return requestClient.post<Record<string, any>>(
    '/quick/folder/rename',
    data,
  );
}

export async function deleteQuickFolderApi(data: { folder: string }) {
  return requestClient.post<Record<string, any>>(
    '/quick/folder/delete',
    data,
  );
}

export async function uploadSearchIconApi(data: {
  content: string;
  filename: string;
}) {
  return requestClient.post<{ filename?: string; url: string }>(
    '/home/icon-upload',
    data,
  );
}

export async function getPublicBrandingApi() {
  return requestClient.get<BusinessApi.HomeBranding>('/site/branding');
}

export async function getBrandingConfigApi() {
  return requestClient.get<{
    branding: BusinessApi.HomeBranding;
    footer: BusinessApi.HomeFooter;
    home_title: string;
  }>('/system/branding');
}

export async function saveBrandingConfigApi(data: {
  branding: BusinessApi.HomeBranding;
  footer?: BusinessApi.HomeFooter;
}) {
  return requestClient.put<{
    branding: BusinessApi.HomeBranding;
    footer: BusinessApi.HomeFooter;
    home_title: string;
    message: string;
  }>('/system/branding', data);
}

export async function uploadBrandingApi(data: {
  content: string;
  filename: string;
  kind: 'avatar' | 'favicon' | 'login_image' | 'logo';
}) {
  return requestClient.post<{ filename?: string; kind?: string; message?: string; url: string }>(
    '/branding/upload',
    data,
  );
}

export async function updateProfileApi(data: { nickname: string }) {
  return requestClient.post<{ message: string; user: Record<string, any> }>(
    '/auth/profile',
    data,
  );
}

export async function getServicesConfigApi() {
  return requestClient.get<BusinessApi.ServicesConfig>('/services/config');
}

export async function saveServicesConfigApi(data: BusinessApi.ServicesConfig) {
  return requestClient.put<BusinessApi.ServicesConfig>(
    '/services/config',
    data,
  );
}

/* ====================== 软件导航 ====================== */
export async function getSoftwareConfigApi() {
  return requestClient.get<Record<string, any>>('/software/config');
}

export async function saveSoftwareConfigApi(data: Record<string, any>) {
  return requestClient.put<Record<string, any>>('/software/config', data);
}

export async function saveSoftwareCategoryApi(data: Record<string, any>) {
  return requestClient.post<Record<string, any>>(
    '/software/category/save',
    data,
  );
}

export async function deleteSoftwareCategoryApi(index: number) {
  return requestClient.post<Record<string, any>>(
    '/software/category/delete',
    { index },
  );
}

export async function saveSoftwareItemApi(data: Record<string, any>) {
  return requestClient.post<Record<string, any>>('/software/item/save', data);
}

export async function deleteSoftwareItemApi(catIdx: number, itemIdx: number) {
  return requestClient.post<Record<string, any>>('/software/item/delete', {
    catIdx,
    itemIdx,
  });
}

/* ====================== 远程软件 ====================== */
export async function getRemoteConfigApi() {
  return requestClient.get<Record<string, any>>('/remote/config');
}

export async function saveRemoteConfigApi(data: Record<string, any>) {
  return requestClient.put<Record<string, any>>('/remote/config', data);
}

export async function saveRemoteItemApi(data: Record<string, any>) {
  return requestClient.post<Record<string, any>>('/remote/item/save', data);
}

export async function deleteRemoteItemApi(index: number) {
  return requestClient.post<Record<string, any>>('/remote/item/delete', {
    index,
  });
}

/* ====================== 在线工具 ====================== */
export async function getToolsConfigApi() {
  return requestClient.get<Record<string, any>>('/tools/config');
}

export async function saveToolsConfigApi(data: Record<string, any>) {
  return requestClient.put<Record<string, any>>('/tools/config', data);
}

export async function saveToolItemApi(data: Record<string, any>) {
  return requestClient.post<Record<string, any>>('/tools/item/save', data);
}

export async function deleteToolItemApi(index: number) {
  return requestClient.post<Record<string, any>>('/tools/item/delete', {
    index,
  });
}

export async function saveToolCategoryApi(data: Record<string, any>) {
  return requestClient.post<Record<string, any>>('/tools/category/save', data);
}

export async function deleteToolCategoryApi(index: number) {
  return requestClient.post<Record<string, any>>('/tools/category/delete', {
    index,
  });
}

/* ====================== 休闲娱乐 ====================== */
export async function getEntertainmentConfigApi() {
  return requestClient.get<Record<string, any>>('/entertainment/config');
}

export async function saveEntertainmentConfigApi(data: Record<string, any>) {
  return requestClient.put<Record<string, any>>('/entertainment/config', data);
}

export async function saveEntertainmentCategoryApi(data: Record<string, any>) {
  return requestClient.post<Record<string, any>>(
    '/entertainment/category/save',
    data,
  );
}

export async function deleteEntertainmentCategoryApi(index: number) {
  return requestClient.post<Record<string, any>>(
    '/entertainment/category/delete',
    { index },
  );
}

export async function saveEntertainmentSiteApi(data: Record<string, any>) {
  return requestClient.post<Record<string, any>>(
    '/entertainment/site/save',
    data,
  );
}

export async function deleteEntertainmentSiteApi(index: number) {
  return requestClient.post<Record<string, any>>(
    '/entertainment/site/delete',
    { index },
  );
}

/* ====================== 作品展示 ====================== */
export async function getWorksConfigApi() {
  return requestClient.get<Record<string, any>>('/works/config');
}

export async function saveWorksConfigApi(data: Record<string, any>) {
  return requestClient.put<Record<string, any>>('/works/config', data);
}

export async function saveWorksProjectApi(data: Record<string, any>) {
  return requestClient.post<Record<string, any>>('/works/project/save', data);
}

export async function deleteWorksProjectApi(index: number) {
  return requestClient.post<Record<string, any>>('/works/project/delete', {
    index,
  });
}

/* ====================== 商城 ====================== */
export async function getShopPageApi() {
  return requestClient.get<Record<string, any>>('/shop/page');
}

export async function saveShopPageApi(data: Record<string, any>) {
  return requestClient.put<Record<string, any>>('/shop/page', data);
}

export async function getShopLegalApi() {
  return requestClient.get<Record<string, any>>('/shop/legal');
}

export async function saveShopLegalApi(data: Record<string, any>) {
  return requestClient.put<Record<string, any>>('/shop/legal', data);
}

export async function getShopContactApi() {
  return requestClient.get<Record<string, any>>('/shop/contact');
}

export async function saveShopContactApi(data: Record<string, any>) {
  return requestClient.put<Record<string, any>>('/shop/contact', data);
}

export async function uploadShopImageApi(data: { data: string; name?: string }) {
  return requestClient.post<{ filename: string; url: string }>(
    '/shop/upload',
    data,
  );
}

export async function deleteShopUploadApi(url: string) {
  return requestClient.post<Record<string, any>>('/shop/upload/delete', {
    url,
  });
}

export async function getShopPayApi() {
  return requestClient.get<{
    form: Record<string, any>;
    pay: Record<string, any>;
    query: Record<string, any>;
  }>('/shop/pay');
}

export async function saveShopPayApi(data: Record<string, any>) {
  return requestClient.put<Record<string, any>>('/shop/pay', data);
}

export async function getShopPushApi() {
  return requestClient.get<Record<string, any>>('/shop/push');
}

export async function saveShopPushApi(data: Record<string, any>) {
  return requestClient.put<Record<string, any>>('/shop/push', data);
}

export async function shopPushTestApi(channel: string) {
  return requestClient.post<Record<string, any>>('/shop/push/test', {
    channel,
  });
}

export async function shopPushProcessApi() {
  return requestClient.post<Record<string, any>>('/shop/push/process', {});
}

export async function shopPushLogClearApi(days = 0) {
  return requestClient.post<Record<string, any>>('/shop/push/log/clear', {
    days,
  });
}

export async function getShopPushLogsApi(params?: Record<string, any>) {
  return requestClient.get<{
    log_count: number;
    page: number;
    pages: number;
    per: number;
    rows: Record<string, any>[];
    total: number;
  }>('/shop/push/logs', { params });
}

export async function getShopProductsApi() {
  return requestClient.get<{
    categories: Record<string, any>[];
    products: Record<string, any>[];
  }>('/shop/products');
}

export async function saveShopProductApi(data: Record<string, any>) {
  return requestClient.post<Record<string, any>>('/shop/product/save', data);
}

export async function deleteShopProductApi(id: string) {
  return requestClient.post<Record<string, any>>('/shop/product/delete', {
    id,
  });
}

export async function moveShopProductApi(id: string, dir: 'down' | 'up') {
  return requestClient.post<Record<string, any>>('/shop/product/move', {
    id,
    dir,
  });
}

export async function saveShopCategoryApi(data: Record<string, any>) {
  return requestClient.post<Record<string, any>>('/shop/category/save', data);
}

export async function deleteShopCategoryApi(key: string) {
  return requestClient.post<Record<string, any>>('/shop/category/delete', {
    key,
  });
}

export async function getShopOrdersApi(params: Record<string, any>) {
  return requestClient.get<Record<string, any>>('/shop/orders', { params });
}

export async function bulkShopOrdersApi(data: Record<string, any>) {
  return requestClient.post<Record<string, any>>('/shop/orders/bulk', data);
}

export async function setShopOrderStatusApi(order_no: string, status: string) {
  return requestClient.post<Record<string, any>>('/shop/order/status', {
    order_no,
    status,
  });
}

export async function deleteShopOrderApi(order_no: string) {
  return requestClient.post<Record<string, any>>('/shop/order/delete', {
    order_no,
  });
}

export async function setShopOrderAdminNoteApi(
  order_no: string,
  admin_note: string,
) {
  return requestClient.post<Record<string, any>>('/shop/order/note', {
    order_no,
    admin_note,
  });
}

export async function exportShopOrdersApi(params: Record<string, any>) {
  return requestClient.get<{ content: string; filename: string }>(
    '/shop/orders/export',
    { params },
  );
}

export async function getShopSecurityApi() {
  return requestClient.get<Record<string, any>>('/shop/security');
}

export async function shopSecurityActionApi(data: Record<string, any>) {
  return requestClient.post<Record<string, any>>(
    '/shop/security/action',
    data,
  );
}

export async function getShopAuditApi(params: Record<string, any>) {
  return requestClient.get<Record<string, any>>('/shop/audit', { params });
}

/* ====================== 网友投递（申请收录） ====================== */
export async function getSubmissionsApi(params?: Record<string, any>) {
  return requestClient.get<Record<string, any>>('/submissions', { params });
}

export async function updateSubmissionStatusApi(id: string, status: string) {
  return requestClient.post<Record<string, any>>('/submissions/status', {
    id,
    status,
  });
}

export async function deleteSubmissionApi(id: string) {
  return requestClient.post<Record<string, any>>('/submissions/delete', {
    id,
  });
}

export async function approveSubmissionApi(data: Record<string, any>) {
  return requestClient.post<Record<string, any>>('/submissions/approve', data);
}

export async function clearShopAuditApi(days: number) {
  return requestClient.post<Record<string, any>>('/shop/audit/clear', {
    days,
  });
}

/* ====================== yhtools ====================== */
export async function getYhtoolsConfigApi() {
  return requestClient.get<Record<string, any>>('/yhtools/config');
}

export async function saveYhtoolsStartupKeyApi(data: {
  startup_code: string;
  max_attempts?: number;
  lock_seconds_on_fail?: number;
}) {
  return requestClient.post<Record<string, any>>('/yhtools/startup_key', data);
}

export async function yhtoolsCategoryActionApi(
  action: 'add' | 'delete' | 'edit' | 'move',
  data: Record<string, any>,
) {
  return requestClient.post<Record<string, any>>(
    `/yhtools/category/${action}`,
    data,
  );
}

export async function yhtoolsItemActionApi(data: Record<string, any>) {
  return requestClient.post<Record<string, any>>('/yhtools/item', data);
}

export async function yhtoolsPublishApi() {
  return requestClient.post<Record<string, any>>('/yhtools/publish', {});
}

export async function saveYhtoolsUpdateApi(data: Record<string, any>) {
  return requestClient.put<Record<string, any>>('/yhtools/update', data);
}

/* ====================== CloudZone ====================== */
export async function getCloudzoneConfigApi() {
  return requestClient.get<{
    config: Record<string, any>;
    has_password: boolean;
  }>('/cloudzone/config');
}

export async function saveCloudzoneConfigApi(data: Record<string, any>) {
  return requestClient.put<{
    config: Record<string, any>;
    has_password: boolean;
  }>('/cloudzone/config', data);
}

export async function publishCloudzoneApi() {
  return requestClient.post<Record<string, any>>('/cloudzone/publish', {});
}

export async function saveCloudzoneUpdateApi(data: Record<string, any>) {
  return requestClient.put<Record<string, any>>('/cloudzone/update', data);
}

export async function getCloudzoneNodeStatusApi() {
  return requestClient.get<{
    node_status: Record<string, any>;
    server_time: number;
  }>('/cloudzone/node_status');
}

export async function getCloudzoneEnrollApi() {
  return requestClient.get<{
    cluster: {
      enabled: boolean;
      token: string;
      created_at: string;
      updated_at: string;
    };
    pending: Record<string, any>[];
    pending_count: number;
  }>('/cloudzone/enroll');
}

export async function cloudzoneEnrollTokenApi(data: {
  action: 'disable' | 'enable' | 'rotate';
}) {
  return requestClient.post<Record<string, any>>('/cloudzone/enroll/token', data);
}

export async function importCloudzonePendingApi(data: { node_id: string }) {
  return requestClient.post<Record<string, any>>('/cloudzone/pending/import', data);
}

export async function rejectCloudzonePendingApi(data: { node_id: string }) {
  return requestClient.post<Record<string, any>>('/cloudzone/pending/reject', data);
}

export async function getCloudzoneDevicesApi() {
  return requestClient.get<{
    devices: Record<string, any>[];
    epoch: number;
    online_window_seconds: number;
  }>('/cloudzone/devices');
}

export async function revokeCloudzoneDeviceApi(data: { device_id: string; revoked: boolean }) {
  return requestClient.post<Record<string, any>>('/cloudzone/device/revoke', data);
}

export async function deleteCloudzoneDeviceApi(data: { device_id: string }) {
  return requestClient.post<Record<string, any>>('/cloudzone/device/delete', data);
}

export async function rebuildCloudzoneIndexApi(data: { node_id: string }) {
  return requestClient.post<Record<string, any>>('/cloudzone/index/rebuild', data);
}

export async function revokeAllCloudzoneSessionsApi() {
  return requestClient.post<Record<string, any>>('/cloudzone/revoke_all', {});
}

/* ====================== 用户 ====================== */
export async function getUsersApi() {
  return requestClient.get<{
    permission_modules: { key: string; label: string; ops: string[] }[];
    roles: Record<string, string>;
    users: Record<string, any>[];
  }>('/users');
}

/* ====================== 用户 ====================== */

export async function saveUserApi(data: Record<string, any>) {
  return requestClient.post<Record<string, any>>('/users/save', data);
}

export async function deleteUserApi(index: number) {
  return requestClient.post<Record<string, any>>('/users/delete', { index });
}

export async function resetUserPasswordApi(data: {
  index: number;
  password: string;
}) {
  return requestClient.post<Record<string, any>>(
    '/users/reset-password',
    data,
  );
}

/** 超级管理员重置他人两步验证（2FA） */
export async function resetUser2faApi(data: { index: number }) {
  return requestClient.post<Record<string, any>>('/users/reset-2fa', data);
}

/* ====================== 账号安全 / 登录日志 / 在线会话 ====================== */
export async function changePasswordApi(data: {
  new_password: string;
  old_password: string;
}) {
  return requestClient.post<{ message: string }>(
    '/auth/change-password',
    data,
  );
}

export async function getSecurityConfigApi() {
  return requestClient.get<Record<string, any>>('/security/config');
}

export async function saveSecurityConfigApi(data: Record<string, any>) {
  return requestClient.post<{ config: Record<string, any>; message: string }>(
    '/security/config',
    data,
  );
}

export async function getLoginLogsApi(params?: Record<string, any>) {
  return requestClient.get<{
    page: number;
    pages: number;
    per: number;
    rows: Record<string, any>[];
    total: number;
  }>('/security/login-logs', { params });
}

export async function clearLoginLogsApi(days = 0) {
  return requestClient.post<{ cleared: number; message: string }>(
    '/security/login-logs',
    { days },
  );
}

export async function getSecuritySessionsApi(params?: Record<string, any>) {
  return requestClient.get<{
    page: number;
    pages: number;
    per: number;
    rows: Record<string, any>[];
    total: number;
  }>('/security/sessions', { params });
}

export async function revokeSecuritySessionApi(sid: string) {
  return requestClient.post<{ message: string }>(
    '/security/sessions/revoke',
    { sid },
  );
}

export async function revokeAllSecuritySessionsApi() {
  return requestClient.post<{ message: string; revoked: number }>(
    '/security/sessions/revoke-all',
    {},
  );
}

/* ====================== 审批中心 ====================== */
export async function getApprovalsApi(params?: Record<string, any>) {
  return requestClient.get<{
    counts: Record<string, number>;
    page: number;
    pages: number;
    per: number;
    rows: Record<string, any>[];
    total: number;
  }>('/approvals/list', { params });
}

export async function clearApprovalsApi(days = 0) {
  return requestClient.post<{ cleared: number; message: string }>(
    '/approvals/clear',
    { days },
  );
}

export async function approveApprovalApi(data: {
  id: string;
  remark?: string;
}) {
  return requestClient.post<{ message: string }>('/approvals/approve', data);
}

export async function rejectApprovalApi(data: {
  id: string;
  remark?: string;
}) {
  return requestClient.post<{ message: string }>('/approvals/reject', data);
}

/* ====================== 配置回滚 ====================== */
export async function getContentHistoryApi(params?: Record<string, any>) {
  return requestClient.get<{
    modules: Record<string, string>;
    page: number;
    pages: number;
    per: number;
    rows: Record<string, any>[];
    total: number;
  }>('/history/list', { params });
}

export async function clearContentHistoryApi(data: {
  days: number;
  module?: string;
}) {
  return requestClient.post<{ cleared: number; message: string }>(
    '/history/clear',
    data,
  );
}

export async function previewContentHistoryApi(id: string) {
  return requestClient.get<Record<string, any>>('/history/preview', {
    params: { id },
  });
}

export async function restoreContentHistoryApi(id: string) {
  return requestClient.post<Record<string, any>>('/history/restore', { id });
}

/* ====================== 仪表盘图表 / 订单通知 ====================== */
export async function getDashboardChartsApi() {
  return requestClient.get<{
    by_status: Record<string, number>;
    days: { amount: number; count: number; date: string; label: string }[];
    status_map: Record<string, string>;
    top_products: { name: string; qty: number }[];
  }>('/dashboard/charts');
}

export async function getShopNotificationsApi() {
  return requestClient.get<{
    latest_order_at: string;
    pending_submissions: number;
    recent_orders: Record<string, any>[];
  }>('/shop/notifications');
}

export async function getNotificationHistoryApi(params?: Record<string, any>) {
  return requestClient.get<{
    db_error: string;
    hidden_before: string;
    page: number;
    pages: number;
    per: number;
    rows: Record<string, any>[];
    total: number;
  }>('/shop/notifications/history', { params });
}

export async function clearNotificationHistoryApi(days = 0) {
  return requestClient.post<{ hidden_before: string; message: string }>(
    '/shop/notifications/history/clear',
    { days },
  );
}

/* ====================== 系统运维 ====================== */
export async function getSystemInfoApi() {
  return requestClient.get<Record<string, any>>('/system/info');
}

export async function getUnusedUploadsApi() {
  return requestClient.get<{
    bytes: number;
    count: number;
    items: Array<{
      category: string;
      dir: string;
      is_image: boolean;
      mtime: string;
      name: string;
      path: string;
      referenced?: boolean;
      size: number;
      url: string;
    }>;
  }>('/system/unused-uploads');
}

export async function getUploadsScanApi() {
  return requestClient.get<{
    items: Array<{
      category: string;
      dir: string;
      is_image: boolean;
      mtime: string;
      name: string;
      path: string;
      referenced: boolean;
      size: number;
      url: string;
    }>;
    referenced_count: number;
    total: number;
    unused_bytes: number;
    unused_count: number;
  }>('/system/uploads');
}

export async function cleanUploadsApi(data: { files?: string[] } = {}) {
  return requestClient.post<{
    bytes: number;
    deleted: number;
    message: string;
  }>('/system/clean-uploads', data);
}

/* ====================== 备份与迁移 ====================== */
export async function exportBackupApi() {
  return requestClient.get<{
    content: string;
    filename: string;
    format: string;
    size: number;
  }>('/backup/export');
}

export async function importBackupApi(content: string) {
  return requestClient.post<Record<string, any>>('/backup/import', {
    content,
  });
}

export async function exportShopBackupApi() {
  return requestClient.get<Record<string, any>>('/shop/backup/export', { timeout: 180000 });
}

export async function importShopBackupApi(data: Record<string, any>) {
  return requestClient.post<Record<string, any>>('/shop/backup/import', { data }, { timeout: 180000 });
}

export async function importShopLegacyApi(data: Record<string, any>) {
  return requestClient.post<Record<string, any>>('/shop/backup/import-legacy', { legacy: data }, { timeout: 180000 });
}

export async function getShopClawbotApi() {
  return requestClient.get<Record<string, any>>('/shop/clawbot');
}

export async function saveShopClawbotApi(data: Record<string, any>) {
  return requestClient.put<Record<string, any>>('/shop/clawbot', data);
}

export async function createShopClawbotQrApi() {
  return requestClient.post<Record<string, any>>('/shop/clawbot/qr', {});
}

export async function getShopClawbotStatusApi() {
  return requestClient.get<Record<string, any>>('/shop/clawbot/status');
}

export async function testShopClawbotApi() {
  return requestClient.post<Record<string, any>>('/shop/clawbot/test', {});
}

export async function uploadShopBrandImageApi(data: { data: string; kind: 'logo' | 'favicon'; name?: string }) {
  return requestClient.post<Record<string, any>>('/shop/branding/upload', data, { timeout: 120000 });
}

export async function resetShopBrandImageApi(kind: 'logo' | 'favicon') {
  return requestClient.post<Record<string, any>>('/shop/branding/reset', { kind });
}

export async function getShopBrandingApi() {
  return requestClient.get<Record<string, any>>('/shop/branding');
}

export async function saveShopBrandingApi(data: Record<string, any>) {
  return requestClient.put<Record<string, any>>('/shop/branding', data);
}
