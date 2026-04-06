import { defineStore } from 'pinia'
import { ref, markRaw } from 'vue'
import axios from 'axios'

import {
  ArchiveIcon, BarChartIcon, BellIcon, BoxCubeIcon, BoxIcon,
  Calendar2Line, CalenderIcon, ChatIcon, CheckIcon, ChevronDownIcon,
  ChevronRightIcon, DraftIcon, DocsIcon, ErrorHexaIcon, ErrorIcon,
  FlagIcon, FolderIcon, GridIcon, HomeIcon, HorizontalDots,
  InfoCircleIcon, InfoIcon, LayoutDashboardIcon, ListIcon, LocationIcon,
  LogoutIcon, MailBox, MailIcon, MenuIcon, Message2Line, PaperclipIcon,
  PageIcon, PieChartIcon, PlugInIcon, PlusIcon, RefreshIcon, SendIcon,
  SettingsIcon, StaredIcon, SuccessIcon, SupportIcon, TableIcon, TaskIcon,
  TrashIcon, TrashIconLg, UserCircleIcon, UserGroupIcon, WarningIcon
} from '@/icons'

const iconMap = {
  ArchiveIcon:         markRaw(ArchiveIcon),
  BarChartIcon:        markRaw(BarChartIcon),
  BellIcon:            markRaw(BellIcon),
  BoxCubeIcon:         markRaw(BoxCubeIcon),
  BoxIcon:             markRaw(BoxIcon),
  Calendar2Line:       markRaw(Calendar2Line),
  CalenderIcon:        markRaw(CalenderIcon),
  ChatIcon:            markRaw(ChatIcon),
  CheckIcon:           markRaw(CheckIcon),
  ChevronDownIcon:     markRaw(ChevronDownIcon),
  ChevronRightIcon:    markRaw(ChevronRightIcon),
  DraftIcon:           markRaw(DraftIcon),
  DocsIcon:            markRaw(DocsIcon),
  ErrorHexaIcon:       markRaw(ErrorHexaIcon),
  ErrorIcon:           markRaw(ErrorIcon),
  FlagIcon:            markRaw(FlagIcon),
  FolderIcon:          markRaw(FolderIcon),
  GridIcon:            markRaw(GridIcon),
  HomeIcon:            markRaw(HomeIcon),
  HorizontalDots:      markRaw(HorizontalDots),
  InfoCircleIcon:      markRaw(InfoCircleIcon),
  InfoIcon:            markRaw(InfoIcon),
  LayoutDashboardIcon: markRaw(LayoutDashboardIcon),
  ListIcon:            markRaw(ListIcon),
  LocationIcon:        markRaw(LocationIcon),
  LogoutIcon:          markRaw(LogoutIcon),
  MailBox:             markRaw(MailBox),
  MailIcon:            markRaw(MailIcon),
  MenuIcon:            markRaw(MenuIcon),
  Message2Line:        markRaw(Message2Line),
  PaperclipIcon:       markRaw(PaperclipIcon),
  PageIcon:            markRaw(PageIcon),
  PieChartIcon:        markRaw(PieChartIcon),
  PlugInIcon:          markRaw(PlugInIcon),
  PlusIcon:            markRaw(PlusIcon),
  RefreshIcon:         markRaw(RefreshIcon),
  SendIcon:            markRaw(SendIcon),
  SettingsIcon:        markRaw(SettingsIcon),
  StaredIcon:          markRaw(StaredIcon),
  SuccessIcon:         markRaw(SuccessIcon),
  SupportIcon:         markRaw(SupportIcon),
  TableIcon:           markRaw(TableIcon),
  TaskIcon:            markRaw(TaskIcon),
  TrashIcon:           markRaw(TrashIcon),
  TrashIconLg:         markRaw(TrashIconLg),
  UserCircleIcon:      markRaw(UserCircleIcon),
  UserGroupIcon:       markRaw(UserGroupIcon),
  WarningIcon:         markRaw(WarningIcon),
}

export const useMenuStore = defineStore('menu', () => {
  const menuGroups = ref([])
  const loaded = ref(false)

  const fetchMenus = async (force = false) => {
    if (loaded.value && !force) return

    try {
        const raw = localStorage.getItem('admin_user')
        const user = raw ? JSON.parse(raw) : null
        if (!user?.role_id) return

        const response = await axios.get(`/admin/hak-akses/roles/${user.role_id}`)
        if (!response.data.success) return

        const { groups } = response.data.data

        menuGroups.value = groups
            .map(group => ({
                title: group.title,
                items: group.items
                    .filter(item => {
                        if (item.sub_items?.length) {
                            item.sub_items = item.sub_items.filter(s => s.permissions?.read)
                            return item.sub_items.length > 0
                        }
                        return item.permissions?.read
                    })
                    .map(item => ({
                        name: item.name,
                        path: item.path ?? undefined,
                        icon: iconMap[item.icon] ?? markRaw(GridIcon),
                        permissions: item.permissions,
                        subItems: item.sub_items?.length
                            ? item.sub_items.map(sub => ({
                                name: sub.name,
                                path: sub.path,
                                permissions: sub.permissions,
                            }))
                            : undefined,
                    })),
            }))
            .filter(group => group.items.length > 0)

        loaded.value = true
    } catch (err) {
        console.error('Gagal fetch menu:', err)
    }
  }

  const invalidate = () => {
    loaded.value = false
    menuGroups.value = []
  }

  return { menuGroups, loaded, fetchMenus, invalidate }
})