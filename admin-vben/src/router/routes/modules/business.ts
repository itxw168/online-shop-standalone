import type { RouteRecordRaw } from 'vue-router';

const routes: RouteRecordRaw[] = [
  {
    name: 'Profile',
    path: '/profile',
    component: () => import('#/views/profile/index.vue'),
    meta: {
      hideInMenu: true,
      icon: 'lucide:user-round',
      title: '个人中心',
    },
  },
  {
    name: 'ShopRoot',
    path: '/shop',
    redirect: '/shop/tutorial',
    meta: { hideInMenu: true },
  },
  {
    name: 'ShopDashboard',
    path: '/shop/dashboard',
    component: () => import('#/views/shop/dashboard.vue'),
    meta: { icon: 'lucide:layout-dashboard', order: 1, permission: 'shop_orders', title: '仪表盘' },
  },
  {
    name: 'ShopOrders',
    path: '/shop/orders',
    component: () => import('#/views/shop/orders.vue'),
    meta: { icon: 'lucide:receipt-text', order: 2, permission: 'shop_orders', title: '订单管理' },
  },
  {
    name: 'ShopProducts',
    path: '/shop/products',
    component: () => import('#/views/shop/products.vue'),
    meta: { icon: 'lucide:package', order: 3, permission: 'shop_products', title: '商品管理' },
  },
  {
    name: 'ShopCategories',
    path: '/shop/categories',
    component: () => import('#/views/shop/categories.vue'),
    meta: { icon: 'lucide:folder-tree', order: 4, permission: 'shop_categories', title: '分类管理' },
  },
  {
    name: 'ShopPage',
    path: '/shop/page',
    component: () => import('#/views/shop/page.vue'),
    meta: { icon: 'lucide:file-text', order: 5, permission: 'shop_page', title: '首页配置' },
  },
  {
    name: 'ShopBranding',
    path: '/shop/branding',
    component: () => import('#/views/shop/branding.vue'),
    meta: { icon: 'lucide:image', order: 6, permission: 'shop_branding', title: '版权配置' },
  },
  {
    name: 'ShopContact',
    path: '/shop/contact',
    component: () => import('#/views/shop/contact.vue'),
    meta: { icon: 'lucide:contact', order: 7, permission: 'shop_contact', title: '联系方式' },
  },
  {
    name: 'ShopPay',
    path: '/shop/pay',
    component: () => import('#/views/shop/pay.vue'),
    meta: { icon: 'lucide:wallet', order: 8, permission: 'shop_pay', title: '收款配置' },
  },
  {
    name: 'ShopPush',
    path: '/shop/push',
    component: () => import('#/views/shop/push.vue'),
    meta: { icon: 'lucide:bell-ring', order: 9, permission: 'shop_push', title: '消息推送' },
  },
  {
    name: 'ShopNotifications',
    path: '/shop/notifications',
    component: () => import('#/views/shop/notifications.vue'),
      meta: { icon: 'lucide:bell-dot', order: 10, permission: 'shop_audit', title: '订单动态' },
  },
  {
    name: 'ShopSecurity',
    path: '/shop/security',
    component: () => import('#/views/shop/security.vue'),
    meta: { icon: 'lucide:shield-alert', order: 11, permission: 'shop_security', title: '限流记录' },
  },
  {
    name: 'ShopAudit',
    path: '/shop/audit',
    component: () => import('#/views/shop/audit.vue'),
    meta: { icon: 'lucide:scroll-text', order: 12, permission: 'shop_audit', title: '操作日志' },
  },
  {
    name: 'ShopBackup',
    path: '/shop/backup',
    component: () => import('#/views/shop/backup.vue'),
    meta: { icon: 'lucide:database-backup', order: 13, permission: 'shop_backup', title: '备份迁移' },
  },
  {
    name: 'ShopLegal',
    path: '/shop/legal',
    component: () => import('#/views/shop/legal.vue'),
    meta: { icon: 'lucide:shield-check', order: 15, permission: 'shop_page', title: '协议与隐私' },
  },
  {
    name: 'ShopAbout',
    path: '/shop/about',
    component: () => import('#/views/shop/about.vue'),
    meta: { icon: 'lucide:heart-handshake', order: 14, permission: 'shop_about', title: '关于作者' },
  },

  {
    name: 'ShopTutorial',
    path: '/shop/tutorial',
    component: () => import('#/views/shop/tutorial.vue'),
    meta: { icon: 'lucide:book-open-text', order: 16, permission: 'shop_orders', title: '使用教程' },
  },
];

export default routes;
