import http from './http'
import type { Permission, RoleWithPermissions } from '../types/rbac'

type ApiResponse<T> = {
  data: T
}

export const getRoles = async () => {
  const response = await http.get<ApiResponse<RoleWithPermissions[]>>('/roles')
  return response.data.data
}

export const getPermissions = async () => {
  const response = await http.get<ApiResponse<Permission[]>>('/permissions')
  return response.data.data
}

export const syncRolePermissions = async (roleId: number, permissionIds: number[]) => {
  const response = await http.put<ApiResponse<RoleWithPermissions>>(`/roles/${roleId}/permissions`, {
    permission_ids: permissionIds
  })

  return response.data.data
}
