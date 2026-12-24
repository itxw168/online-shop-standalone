<script lang="ts" setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';

export interface AdminSelectOption {
  label: string;
  value: any;
}

const props = withDefaults(
  defineProps<{
    disabled?: boolean;
    fullWidth?: boolean;
    modelValue?: any;
    options?: AdminSelectOption[];
    placeholder?: string;
  }>(),
  {
    disabled: false,
    fullWidth: false,
    modelValue: '',
    options: () => [],
    placeholder: '请选择',
  },
);

const emit = defineEmits<{
  'update:modelValue': [value: any];
}>();

const rootRef = ref<HTMLElement | null>(null);
const dropdownRef = ref<HTMLElement | null>(null);
const open = ref(false);
const dropdownStyle = ref<Record<string, string>>({});

const selected = computed(() =>
  props.options.find((opt) => opt.value === props.modelValue),
);
const displayLabel = computed(() => selected.value?.label ?? '');

function updatePosition() {
  const el = rootRef.value;
  if (!el) return;
  const rect = el.getBoundingClientRect();
  const rootFont =
    Number.parseFloat(getComputedStyle(document.documentElement).fontSize) ||
    16;
  const optionHeight = 2 * rootFont;
  const maxDropdownHeight = 16.25 * rootFont;
  const estHeight = Math.min(
    maxDropdownHeight,
    Math.max(1, props.options.length) * optionHeight + 1.5 * rootFont,
  );
  const spaceBelow = window.innerHeight - rect.bottom - 12;
  const spaceAbove = rect.top - 12;
  const style: Record<string, string> = {
    left: `${Math.max(8, rect.left)}px`,
    minWidth: `${Math.round(rect.width)}px`,
    position: 'fixed',
  };
  if (spaceBelow < estHeight && spaceAbove > spaceBelow) {
    const height = Math.min(estHeight, Math.max(60, spaceAbove));
    style.top = `${rect.top - height - 6}px`;
    style.maxHeight = `${height}px`;
  } else {
    style.top = `${rect.bottom + 6}px`;
    style.maxHeight = `${Math.max(60, Math.min(maxDropdownHeight, spaceBelow))}px`;
  }
  dropdownStyle.value = style;
}

async function adjustPosition() {
  await nextTick();
  const dropdown = dropdownRef.value;
  if (!dropdown) return;
  const rect = dropdown.getBoundingClientRect();
  const style = { ...dropdownStyle.value };
  const maxLeft = window.innerWidth - rect.width - 8;
  if (rect.left > maxLeft) {
    style.left = `${Math.max(8, maxLeft)}px`;
  }
  const maxTop = window.innerHeight - rect.height - 8;
  if (rect.top > maxTop) {
    style.top = `${Math.max(8, maxTop)}px`;
  }
  dropdownStyle.value = style;
}

function toggle() {
  if (props.disabled) return;
  if (!open.value) {
    updatePosition();
    open.value = true;
    nextTick(() => adjustPosition());
  } else {
    open.value = false;
  }
}

function choose(opt: AdminSelectOption) {
  emit('update:modelValue', opt.value);
  open.value = false;
}

function onDocumentClick(event: MouseEvent) {
  const target = event.target as Node;
  const inRoot = rootRef.value?.contains(target);
  const inDropdown = dropdownRef.value?.contains(target);
  if (!inRoot && !inDropdown) {
    open.value = false;
  }
}

function onKeydown(event: KeyboardEvent) {
  if (event.key === 'Escape') {
    open.value = false;
  }
}

function onViewportChange() {
  if (open.value) {
    updatePosition();
  }
}

onMounted(() => {
  document.addEventListener('click', onDocumentClick);
  document.addEventListener('keydown', onKeydown);
  window.addEventListener('resize', onViewportChange);
  window.addEventListener('scroll', onViewportChange, true);
});

onBeforeUnmount(() => {
  document.removeEventListener('click', onDocumentClick);
  document.removeEventListener('keydown', onKeydown);
  window.removeEventListener('resize', onViewportChange);
  window.removeEventListener('scroll', onViewportChange, true);
});
</script>

<template>
  <div
    ref="rootRef"
    class="admin-select"
    :class="{ 'is-disabled': disabled, 'is-full': fullWidth, 'is-open': open }"
  >
    <button
      class="admin-select__control"
      :disabled="disabled"
      type="button"
      @click="toggle"
    >
      <span v-if="displayLabel" class="admin-select__value">
        {{ displayLabel }}
      </span>
      <span v-else class="admin-select__placeholder">{{ placeholder }}</span>
      <svg
        class="admin-select__arrow"
        fill="none"
        stroke="currentColor"
        stroke-linecap="round"
        stroke-linejoin="round"
        stroke-width="2"
        viewBox="0 0 24 24"
      >
        <path d="m6 9 6 6 6-6" />
      </svg>
    </button>

    <Teleport to="body">
      <div
        v-if="open"
        ref="dropdownRef"
        class="admin-select__dropdown"
        :style="dropdownStyle"
      >
        <div v-if="options.length === 0" class="admin-select__empty">
          暂无选项
        </div>
        <button
          v-for="opt in options"
          :key="String(opt.value)"
          class="admin-select__option"
          :class="{ 'is-selected': opt.value === modelValue }"
          type="button"
          @click.stop="choose(opt)"
        >
          <span class="admin-select__option-text">{{ opt.label }}</span>
          <span v-if="opt.value === modelValue" class="admin-select__check">
            ✓
          </span>
        </button>
      </div>
    </Teleport>
  </div>
</template>

<style scoped>
.admin-select {
  position: relative;
  box-sizing: border-box;
  display: inline-flex;
  width: auto;
  min-width: 5.5rem;
  max-width: 100%;
  height: 2.25rem;
  font-family: inherit;
  font-size: 0.875rem;
  line-height: 1;
  vertical-align: middle;
  align-items: center;
}

.admin-select.is-full {
  display: flex;
  width: 100%;
}

.admin-select.is-full .admin-select__control {
  width: 100%;
}

.admin-select__control {
  box-sizing: border-box;
  display: inline-flex;
  width: auto;
  max-width: 100%;
  min-width: 0;
  height: 2.25rem;
  padding: 0 0.75rem;
  font-family: inherit;
  font-size: 0.875rem;
  line-height: 1;
  color: hsl(var(--foreground, 210 6% 21%));
  cursor: pointer;
  background: hsl(var(--background, 0 0% 100%));
  border: 1px solid hsl(var(--border, 214 32% 91%));
  border-radius: 0.375rem;
  outline: none;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  transition:
    border-color 0.2s,
    box-shadow 0.2s;
}

.admin-select__control:hover {
  border-color: hsl(var(--primary, 212 100% 45%));
}

.admin-select.is-open .admin-select__control {
  border-color: hsl(var(--primary, 212 100% 45%));
  box-shadow: 0 0 0 3px hsl(var(--primary, 212 100% 45%) / 16%);
}

.admin-select.is-disabled .admin-select__control {
  cursor: not-allowed;
  opacity: 0.6;
}

.admin-select__value,
.admin-select__placeholder {
  display: flex;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  flex: 1;
  min-width: 0;
  height: 100%;
  line-height: normal;
  text-align: left;
  align-items: center;
}

.admin-select__value {
  color: hsl(var(--foreground, 210 6% 21%));
}

.admin-select__placeholder {
  color: hsl(var(--muted-foreground, 240 3.8% 46.1%));
}

.admin-select__arrow {
  display: block;
  width: 0.875rem;
  height: 0.875rem;
  color: hsl(var(--muted-foreground, 240 3.8% 46.1%));
  flex-shrink: 0;
  transition: transform 0.2s;
}

.admin-select.is-open .admin-select__arrow {
  transform: rotate(180deg);
}

.admin-select__dropdown {
  z-index: 3000;
  box-sizing: border-box;
  width: max-content;
  max-width: min(20rem, calc(100vw - 16px));
  padding: 0.375rem;
  overflow-y: auto;
  background: hsl(var(--card, 0 0% 100%));
  border: 1px solid hsl(var(--border, 214 32% 91%) / 80%);
  border-radius: 0.5rem;
  box-shadow: 0 10px 25px rgb(15 23 42 / 16%);
}

.admin-select__empty {
  padding: 0.625rem 0.75rem;
  font-size: 0.8125rem;
  color: hsl(var(--muted-foreground, 240 3.8% 46.1%));
  text-align: center;
}

.admin-select__option {
  box-sizing: border-box;
  display: flex;
  width: 100%;
  height: 2rem;
  padding: 0 0.625rem;
  font-family: inherit;
  font-size: 0.8125rem;
  color: hsl(var(--foreground, 210 6% 21%));
  white-space: nowrap;
  cursor: pointer;
  background: transparent;
  border: 0;
  border-radius: 0.375rem;
  align-items: center;
  gap: 0.5rem;
  text-align: left;
  transition: background 0.15s;
}

.admin-select__option:hover {
  background: hsl(var(--accent, 240 5% 96%));
}

.admin-select__option.is-selected {
  font-weight: 500;
  color: hsl(var(--primary, 212 100% 45%));
  background: hsl(var(--primary, 212 100% 45%) / 12%);
}

.admin-select__option-text {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  flex: 1;
}

.admin-select__check {
  font-weight: 700;
  flex-shrink: 0;
}

.admin-select__dropdown::-webkit-scrollbar {
  width: 0.375rem;
}

.admin-select__dropdown::-webkit-scrollbar-thumb {
  background: hsl(var(--border, 214 32% 91%));
  border-radius: 3px;
}
</style>
