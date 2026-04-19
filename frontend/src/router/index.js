import { createRouter, createWebHistory } from 'vue-router'
import Login from '../views/Login.vue'
import Register from '../views/Register.vue'
import Dashboard from '../views/Dashboard.vue'
import Admin from '../views/Admin.vue'
import AddNote from '../views/AddNote.vue'
import EditNote from '../views/EditNote.vue'
import Todo from '../views/Todo.vue'
import AddTodo from '../views/AddTodo.vue'
import EditTodo from '../views/EditTodo.vue'

const routes = [
  { path: '/', component: Login },
  { path: '/register', component: Register },
  { path: '/dashboard', component: Dashboard },
  { path: '/admin', component: Admin },
  { path: '/notes/add', component: AddNote },
  { path: '/notes/edit/:id', component: EditNote },
  { path: '/todo', component: Todo },
  { path: '/todo/add', component: AddTodo },
  { path: '/todo/edit/:id', component: EditTodo },
]

const router = createRouter({
  history: createWebHistory(),
  routes
})

router.beforeEach((to, from, next) => {
  const token = localStorage.getItem('token')
  const role = localStorage.getItem('role')

  if (
    (to.path === '/dashboard' ||
      to.path === '/admin' ||
      to.path === '/notes/add' ||
      to.path === '/todo' ||
      to.path === '/todo/add' ||
      to.path.startsWith('/notes/edit/') ||
      to.path.startsWith('/todo/edit/')) &&
    !token
  ) {
    return next('/')
  }

  if (to.path === '/admin' && role !== 'admin') {
    return next('/dashboard')
  }

  if (
    (to.path === '/dashboard' ||
      to.path === '/notes/add' ||
      to.path === '/todo' ||
      to.path === '/todo/add' ||
      to.path.startsWith('/notes/edit/') ||
      to.path.startsWith('/todo/edit/')) &&
    role === 'admin'
  ) {
    return next('/admin')
  }

  next()
})

export default router