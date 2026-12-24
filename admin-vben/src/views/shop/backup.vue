<script lang="ts" setup>
import { ref } from 'vue';

import { IconifyIcon } from '@vben/icons';

import { message, Modal } from 'ant-design-vue';

import {
  exportShopBackupApi,
  importShopBackupApi,
  importShopLegacyApi,
} from '#/api';

defineOptions({ name: 'ShopBackup' });

const exporting = ref(false);
const importing = ref(false);
const importingLegacy = ref(false);
const backupInput = ref<HTMLInputElement | null>(null);
const legacyInput = ref<HTMLInputElement | null>(null);
const legacyUploadInput = ref<HTMLInputElement | null>(null);
const legacyFiles = ref<Record<string, File>>({});
const legacyUploads = ref<File[]>([]);

function baseName(path: string) {
  return String(path || '').split('/').pop() || '';
}

function readFileBase64(file: File): Promise<string> {
  return new Promise((resolve, reject) => {
    const reader = new FileReader();
    reader.onerror = () => reject(new Error('读取文件失败'));
    reader.onload = () => {
      const result = String(reader.result || '');
      resolve(result.includes(',') ? result.slice(result.indexOf(',') + 1) : result);
    };
    reader.readAsDataURL(file);
  });
}

async function exportBackup() {
  exporting.value = true;
  try {
    const res = await exportShopBackupApi();
    const blob = new Blob([JSON.stringify(res, null, 2)], {
      type: 'application/json;charset=utf-8',
    });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `online-shop-backup-${new Date().toISOString().replace(/[:.]/g, '-').slice(0, 19)}.shopbak.json`;
    a.click();
    URL.revokeObjectURL(url);
    message.success('完整备份已导出');
  } catch {
    message.error('完整备份导出失败');
  } finally {
    exporting.value = false;
  }
}

function chooseBackupFile() {
  backupInput.value?.click();
}

async function onBackupFile(event: Event) {
  const input = event.target as HTMLInputElement;
  const file = input.files?.[0];
  input.value = '';
  if (!file) return;
  let data: Record<string, any>;
  try {
    data = JSON.parse(await file.text());
  } catch {
    message.error('备份文件不是有效的 JSON');
    return;
  }
  if (data?.format !== 'online-shop-backup') {
    message.error('这不是独立商城的完整备份文件');
    return;
  }
  Modal.confirm({
    title: '导入完整备份',
    content: '将用备份中的配置、订单和上传图片覆盖当前数据；系统会先自动生成导入前备份。确定继续吗？',
    okText: '导入并覆盖',
    okType: 'danger',
    cancelText: '取消',
    async onOk() {
      importing.value = true;
      try {
        const res = await importShopBackupApi(data);
        message.success(res.msg || '导入成功');
        if (res.requires_relogin) {
          message.warning('后台账号已随备份恢复，请重新登录');
        }
      } finally {
        importing.value = false;
      }
    },
  });
}

function chooseLegacyFiles() {
  legacyInput.value?.click();
}

function onLegacyFiles(event: Event) {
  const input = event.target as HTMLInputElement;
  const next = { ...legacyFiles.value };
  for (const file of Array.from(input.files || [])) {
    const name = baseName(file.name).toLowerCase();
    if (name === 'shop.json') next['shop.json'] = file;
    else if (name === 'shop.db') next['shop.db'] = file;
    else if (name === 'config.secret.php') next['config.secret.php'] = file;
    else if (name === 'account.php') next['account.php'] = file;
  }
  legacyFiles.value = next;
  input.value = '';
}

function chooseLegacyUploads() {
  legacyUploadInput.value?.click();
}

function onLegacyUploads(event: Event) {
  const input = event.target as HTMLInputElement;
  legacyUploads.value = Array.from(input.files || []).filter((f) => /\.(png|jpe?g|gif|webp)$/i.test(f.name));
  input.value = '';
}

async function submitLegacy() {
  const files = legacyFiles.value;
  if (!files['shop.json'] && !files['shop.db']) {
    message.warning('请至少选择旧版的 shop.json 或 shop.db');
    return;
  }
  const payload: Record<string, any> = {};
  if (files['shop.json']) payload.shop_json = await readFileBase64(files['shop.json']);
  if (files['shop.db']) payload.shop_db = await readFileBase64(files['shop.db']);
  if (files['config.secret.php']) payload.secret_php = await readFileBase64(files['config.secret.php']);
  if (files['account.php']) payload.account_php = await readFileBase64(files['account.php']);
  if (legacyUploads.value.length) {
    payload.uploads = await Promise.all(
      legacyUploads.value.map(async (file) => ({
        name: baseName((file as any).webkitRelativePath || file.name),
        data: await readFileBase64(file),
      })),
    );
  }
  Modal.confirm({
    title: '导入旧版商城数据',
    content: '此操作会恢复旧版配置和/或订单数据，并自动生成导入前备份。旧版 shop.json 如已加密，请同时选择旧站的 secret/config.secret.php。确定继续吗？',
    okText: '导入旧版数据',
    okType: 'danger',
    cancelText: '取消',
    async onOk() {
      importingLegacy.value = true;
      try {
        const res = await importShopLegacyApi(payload);
        message.success(res.msg || '旧版数据导入成功');
        if (res.requires_relogin) {
          message.warning('后台账号已随旧版数据恢复，请重新登录');
        }
      } finally {
        importingLegacy.value = false;
      }
    },
  });
}

function clearLegacy() {
  legacyFiles.value = {};
  legacyUploads.value = [];
}
</script>

<template>
  <div class="space-y-5 p-5">
    <div class="rounded-xl border border-border bg-card px-6 py-5 shadow-sm">
      <div class="flex items-center gap-2 text-lg font-semibold">
        <IconifyIcon class="size-5 text-primary" icon="lucide:database-backup" />
        备份迁移
      </div>
      <div class="mt-1 text-sm text-muted-foreground">
        换站迁移、升级前备份和灾难恢复。备份包含商城配置、订单与推送/审计数据库、收款码上传图片和后台账号。
      </div>
      <div class="mt-3 rounded-lg border border-amber-300/60 bg-amber-50 px-3 py-2 text-xs leading-6 text-amber-800 dark:border-amber-500/30 dark:bg-amber-950/30 dark:text-amber-300">
        备份文件包含客户订单和联系方式、收款/推送配置，属于敏感文件。请保存在安全位置，不要发到公开网盘、群聊或提交到 Git；导入前系统会自动在当前站生成回滚备份。
      </div>
    </div>

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-2">
      <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
        <div class="flex items-center gap-2 text-base font-semibold">
          <IconifyIcon class="size-5 text-primary" icon="lucide:cloud-download" />
          全量备份（新版本）
        </div>
        <p class="mt-2 text-sm leading-6 text-muted-foreground">
          导出单个 <code>.shopbak.json</code>：配置明文、SQLite 在线快照、上传图片和后台账号；可在另一套独立商城直接导入，导入时会用新站密钥重新加密配置。
        </p>
        <div class="mt-4 flex flex-wrap gap-2">
          <button class="inline-flex h-9 items-center gap-1.5 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground disabled:opacity-60" type="button" :disabled="exporting" @click="exportBackup">
            <IconifyIcon class="size-4" :class="{ 'animate-spin': exporting }" icon="lucide:download" />
            {{ exporting ? '导出中...' : '导出完整备份' }}
          </button>
          <button class="inline-flex h-9 items-center gap-1.5 rounded-md border border-border bg-background px-4 text-sm disabled:opacity-60" type="button" :disabled="importing" @click="chooseBackupFile">
            <IconifyIcon class="size-4" icon="lucide:upload" />
            {{ importing ? '导入中...' : '导入完整备份' }}
          </button>
          <input ref="backupInput" class="hidden" type="file" accept=".json,.shopbak,.shopbak.json" @change="onBackupFile" />
        </div>
        <ul class="mt-4 list-disc space-y-1 pl-5 text-xs leading-6 text-muted-foreground">
          <li>包含：<code>shop.json</code> 配置、<code>shop.db</code> 订单/推送/审计数据、<code>uploads/shop/</code> 图片、后台账号哈希。</li>
          <li>不包含：<code>secret/config.secret.php</code>；导入时自动使用目标站密钥重新加密配置。</li>
          <li>导入会覆盖当前配置、订单/日志、账号；图片会补齐。导入前自动生成 <code>data/backups/preimport-*.shopbak.json</code>。</li>
        </ul>
      </div>

      <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
        <div class="flex items-center gap-2 text-base font-semibold">
          <IconifyIcon class="size-5 text-primary" icon="lucide:history" />
          旧版商城数据导入（兼容）
        </div>
        <p class="mt-2 text-sm leading-6 text-muted-foreground">
          适用于飞牛上已在运行的旧版独立商城。选择旧安装目录中的原始文件即可，不需要先安装新版本。
        </p>
        <div class="mt-4 space-y-2 text-sm">
          <div><button class="inline-flex h-9 items-center gap-1.5 rounded-md border border-border bg-background px-4 text-sm" type="button" @click="chooseLegacyFiles"><IconifyIcon class="size-4" icon="lucide:folder-open" />选择旧版数据文件</button></div>
          <div class="text-xs leading-6 text-muted-foreground">
            可多选：<code>data/shop.json</code>、<code>data/shop.db</code>、<code>data/account.php</code>、<code>secret/config.secret.php</code>。
            <br />旧版 <code>shop.json</code> 若已加密，必须同时选择旧站的 <code>config.secret.php</code>。
          </div>
          <div v-if="Object.keys(legacyFiles).length" class="rounded-md bg-muted/40 px-3 py-2 text-xs">
            已选择：<span v-for="(f, k) in legacyFiles" :key="k" class="mr-3 inline-block">{{ k }}（{{ Math.ceil(f.size / 1024) }}KB）</span>
          </div>
          <div><button class="inline-flex h-9 items-center gap-1.5 rounded-md border border-border bg-background px-4 text-sm" type="button" @click="chooseLegacyUploads"><IconifyIcon class="size-4" icon="lucide:image-plus" />选择旧版上传图片（可选）</button></div>
          <div class="text-xs text-muted-foreground">图片会按文件名恢复到新站的 <code>uploads/shop/</code>；请选择旧站的 <code>uploads/shop</code> 目录或其中的图片。</div>
          <div v-if="legacyUploads.length" class="text-xs text-muted-foreground">已选择 {{ legacyUploads.length }} 张图片</div>
          <input ref="legacyInput" class="hidden" type="file" multiple accept=".json,.db,.php" @change="onLegacyFiles" />
          <input ref="legacyUploadInput" class="hidden" type="file" multiple accept="image/*" webkitdirectory @change="onLegacyUploads" />
        </div>
        <div class="mt-4 flex flex-wrap gap-2">
          <button class="inline-flex h-9 items-center gap-1.5 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground disabled:opacity-60" type="button" :disabled="importingLegacy" @click="submitLegacy">
            <IconifyIcon class="size-4" icon="lucide:upload" />{{ importingLegacy ? '导入中...' : '导入旧版数据' }}
          </button>
          <button class="inline-flex h-9 items-center gap-1.5 rounded-md border border-border bg-background px-4 text-sm" type="button" @click="clearLegacy">清空选择</button>
        </div>
        <p class="mt-3 text-xs leading-6 text-muted-foreground">
          旧版 <code>shop.db</code> 建议先停止旧应用再复制，避免遗漏 WAL 中的最新订单；新版本完整备份不受影响（使用 SQLite 在线快照）。
        </p>
      </div>
    </div>
  </div>
</template>
