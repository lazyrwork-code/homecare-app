<template>
  <aside
    :class="[
      'fixed mt-16 flex flex-col lg:mt-0 top-0 px-5 left-0 bg-white dark:bg-gray-900 dark:border-gray-800 text-gray-900 h-screen transition-all duration-300 ease-in-out z-99999 border-r border-gray-200',
      {
        'lg:w-[290px]': isExpanded || isMobileOpen || isHovered,
        'lg:w-[90px]': !isExpanded && !isHovered,
        'translate-x-0 w-[290px]': isMobileOpen,
        '-translate-x-full': !isMobileOpen,
        'lg:translate-x-0': true,
      },
    ]"
    @mouseenter="!isExpanded && (isHovered = true)"
    @mouseleave="isHovered = false"
  >
    <div
      :class="[
        'py-8 flex',
        !isExpanded && !isHovered ? 'lg:justify-center' : 'justify-center',
      ]"
    >
      <router-link to="/" class="flex items-center gap-2">
        <img
          v-if="isExpanded || isHovered || isMobileOpen"
          class="dark:hidden h-16 w-auto"
          src="/images/logo/logo.png"
          alt="Logo"
        />
        <img
          v-if="isExpanded || isHovered || isMobileOpen"
          class="hidden dark:block h-16 w-auto"
          src="/images/logo/logo-dark.png"
          alt="Logo"
        />
        <img
          v-else
          class="h-16 w-16"
          src="/images/logo/logo-icon.png"
          alt="Logo"
        />

        <span
          v-if="isExpanded || isHovered || isMobileOpen"
          class="text-sm font-semibold text-gray-800 dark:text-white/90 whitespace-nowrap"
        >
          SOMA Homecare
        </span>
      </router-link>
    </div>

    <div class="flex flex-col overflow-y-auto duration-300 ease-linear no-scrollbar">
      <nav class="mb-6">
        <div class="flex flex-col gap-4">
          <div v-for="(menuGroup, groupIndex) in menuGroups" :key="groupIndex">
            <h2
              :class="[
                'mb-4 text-xs uppercase flex leading-[20px] text-gray-400',
                !isExpanded && !isHovered ? 'lg:justify-center' : 'justify-start',
              ]"
            >
              <template v-if="isExpanded || isHovered || isMobileOpen">
                {{ menuGroup.title }}
              </template>
              <HorizontalDots v-else />
            </h2>

            <ul class="flex flex-col gap-4">
              <li v-for="(item, itemIndex) in menuGroup.items" :key="itemIndex">

                <!-- Parent dengan submenu -->
                <button
                  v-if="item.subItems"
                  @click="toggleSubmenu(groupIndex, itemIndex)"
                  :class="[
                    'menu-item group w-full',
                    isSubmenuOpen(groupIndex, itemIndex) ? 'menu-item-active' : 'menu-item-inactive',
                    !isExpanded && !isHovered ? 'lg:justify-center' : 'lg:justify-start',
                  ]"
                >
                  <span
                    :class="[
                      isSubmenuOpen(groupIndex, itemIndex)
                        ? 'menu-item-icon-active'
                        : 'menu-item-icon-inactive',
                    ]"
                  >
                    <component :is="item.icon" />
                  </span>
                  <span
                    v-if="isExpanded || isHovered || isMobileOpen"
                    class="menu-item-text"
                  >
                    {{ item.name }}
                  </span>
                  <ChevronDownIcon
                    v-if="isExpanded || isHovered || isMobileOpen"
                    :class="[
                      'ml-auto w-5 h-5 transition-transform duration-200',
                      isSubmenuOpen(groupIndex, itemIndex) ? 'rotate-180 text-brand-500' : '',
                    ]"
                  />
                </button>

                <!-- Item biasa (link) -->
                <router-link
                  v-else-if="item.path"
                  :to="item.path"
                  :class="[
                    'menu-item group',
                    isActive(item.path) ? 'menu-item-active' : 'menu-item-inactive',
                  ]"
                >
                  <span
                    :class="[
                      isActive(item.path)
                        ? 'menu-item-icon-active'
                        : 'menu-item-icon-inactive',
                    ]"
                  >
                    <component :is="item.icon" />
                  </span>
                  <span
                    v-if="isExpanded || isHovered || isMobileOpen"
                    class="menu-item-text"
                  >
                    {{ item.name }}
                  </span>
                </router-link>

                <!-- Submenu -->
                <transition
                  @enter="startTransition"
                  @after-enter="endTransition"
                  @before-leave="startTransition"
                  @after-leave="endTransition"
                >
                  <div
                    v-show="
                      isSubmenuOpen(groupIndex, itemIndex) &&
                      (isExpanded || isHovered || isMobileOpen)
                    "
                  >
                    <ul class="mt-2 space-y-1 ml-9">
                      <li v-for="(subItem, subIndex) in item.subItems" :key="subIndex">
                        <router-link
                          :to="subItem.path"
                          :class="[
                            'menu-dropdown-item',
                            isActive(subItem.path)
                              ? 'menu-dropdown-item-active'
                              : 'menu-dropdown-item-inactive',
                          ]"
                        >
                          {{ subItem.name }}
                          <span class="flex items-center gap-1 ml-auto">
                            <span
                              v-if="subItem.new"
                              :class="[
                                'menu-dropdown-badge',
                                isActive(subItem.path)
                                  ? 'menu-dropdown-badge-active'
                                  : 'menu-dropdown-badge-inactive',
                              ]"
                            >
                              new
                            </span>
                            <span
                              v-if="subItem.pro"
                              :class="[
                                'menu-dropdown-badge',
                                isActive(subItem.path)
                                  ? 'menu-dropdown-badge-active'
                                  : 'menu-dropdown-badge-inactive',
                              ]"
                            >
                              pro
                            </span>
                          </span>
                        </router-link>
                      </li>
                    </ul>
                  </div>
                </transition>

              </li>
            </ul>
          </div>
        </div>
      </nav>
      <SidebarWidget v-if="isExpanded || isHovered || isMobileOpen" />
    </div>
  </aside>
</template>

<script setup>
import { ref, onMounted, markRaw } from 'vue'
import { useRoute } from 'vue-router'

import {
  GridIcon,
  SettingsIcon,
  CalenderIcon,
  UserCircleIcon,
  ChatIcon,
  MailIcon,
  DocsIcon,
  PieChartIcon,
  ChevronDownIcon,
  HorizontalDots,
  PageIcon,
  TableIcon,
  ListIcon,
  PlugInIcon,
} from '../../icons'
import SidebarWidget from './SidebarWidget.vue'
import BoxCubeIcon from '@/icons/BoxCubeIcon.vue'
import { useSidebar } from '@/composables/useSidebar'
import axios from 'axios'

const route = useRoute()
const { isExpanded, isMobileOpen, isHovered, openSubmenu } = useSidebar()

const iconMap = {
  GridIcon:        markRaw(GridIcon),
  SettingsIcon:    markRaw(SettingsIcon),
  CalenderIcon:    markRaw(CalenderIcon),
  UserCircleIcon:  markRaw(UserCircleIcon),
  PieChartIcon:    markRaw(PieChartIcon),
  PageIcon:        markRaw(PageIcon),
  TableIcon:       markRaw(TableIcon),
  ListIcon:        markRaw(ListIcon),
  PlugInIcon:      markRaw(PlugInIcon),
  BoxCubeIcon:     markRaw(BoxCubeIcon),
  DocsIcon:        markRaw(DocsIcon),
}

const menuGroups = ref([])

const fetchMenus = async () => {
  try {
    const raw = localStorage.getItem('admin_user')
    const user = raw ? JSON.parse(raw) : null

    if (!user) return

    const response = await axios.get(`/admin/hak-akses/users/${user.id}`)
    if (!response.data.success) return

    const { groups } = response.data.data

    menuGroups.value = groups
      .map(group => ({
        title: group.title,
        items: group.items
          .filter(item => {
            // Filter parent item
            if (item.sub_items?.length) {
              item.sub_items = item.sub_items.filter(sub => sub.override !== 'blocked')
              return item.sub_items.length > 0
            }
            return item.override !== 'blocked'
          })
          .map(item => ({
            name: item.name,
            path: item.path ?? undefined,
            icon: iconMap[item.icon] ?? GridIcon,
            subItems: item.sub_items?.length
              ? item.sub_items.map(sub => ({
                  name: sub.name,
                  path: sub.path,
                  new: sub.is_new,
                  pro: sub.is_pro,
                }))
              : undefined,
          })),
      }))
      .filter(group => group.items.length > 0)

  } catch (err) {
    console.error('Gagal fetch menu:', err)
  }
}

onMounted(() => fetchMenus())

const isActive = (path) => route.path === path

const toggleSubmenu = (groupIndex, itemIndex) => {
  const key = `${groupIndex}-${itemIndex}`
  const idx = openSubmenu.value.indexOf(key)
  if (idx === -1) {
    openSubmenu.value.push(key)
  } else {
    openSubmenu.value.splice(idx, 1)
  }
}

const isSubmenuOpen = (groupIndex, itemIndex) => {
  const key = `${groupIndex}-${itemIndex}`
  return (
    openSubmenu.value.includes(key) ||
    menuGroups.value[groupIndex]?.items[itemIndex]?.subItems?.some((subItem) =>
      isActive(subItem.path)
    )
  )
}

const startTransition = (el) => {
  el.style.height = 'auto'
  const height = el.scrollHeight
  el.style.height = '0px'
  el.offsetHeight
  el.style.height = height + 'px'
}

const endTransition = (el) => {
  el.style.height = ''
}
</script>