import http from './http'
import type { ManagedUser, Role } from '../types/rbac'

type ApiResponse<T> = {
  data: T
}

export const getManagedUsers = async () => {
  const response = await http.get<ApiResponse<ManagedUser[]>>('/users')
  return response.data.data
}

export const getAssignableRoles = async () => {
  const response = await http.get<ApiResponse<Role[]>>('/manage-roles')
  return response.data.data
}

export const updateUserRole = async (userId: number, roleId: number) => {
  const response = await http.put<ApiResponse<ManagedUser>>(`/users/${userId}/role`, {
    role_id: roleId
  })

  return response.data.data
}
