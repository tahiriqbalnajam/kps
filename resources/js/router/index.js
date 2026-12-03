import { createRouter, createWebHashHistory } from 'vue-router'

/* Layout */
import Layout from '@/layout/Layout.vue'

/* Router for modules */
import adminRoutes from './modules/admin'
import errorRoutes from './modules/error'

/*
 * Page caching: every named page inside the Layout is kept alive while its tab
 * is open, so search text, filters, pagination and scroll survive switching
 * menus (see layout/components/AppMain.vue). Set `meta.noCache: true` only on
 * pages that must load fresh each visit: detail/edit/create pages (an :id
 * param, or a list that a create/edit form sends you back to), pages holding a
 * device such as the camera, and money pages whose balances other pages change.
 * Don't put noCache on parent/group records: vue-router merges parent meta into
 * every child.
 */
export const constantRoutes = [
  {
    // Target of the tag bar's "Refresh": drops the page's cached copy, routes
    // here, and views/redirect bounces straight back so the page remounts.
    path: '/redirect',
    component: Layout,
    hidden: true,
    children: [
      {
        path: '/redirect/:path(.*)',
        component: () => import('@/views/redirect/index.vue'),
      },
    ],
  },
  {
    path: '/login',
    component: () => import('@/views/login/index.vue'),
    hidden: true,
  },
  {
    path: '/take-test/:chapterid/:question/:lang',
    component: () => import('@/views/exam/TakeTest.vue'),
    hidden: true,
  },
  {
    path: '/auth-redirect',
    component: () => import('@/views/login/AuthRedirect.vue'),
    hidden: true,
  },
  {
    path: '/404',
    redirect: { name: 'Page404' },
    component: () => import('@/views/error-page/404.vue'),
    hidden: true,
  },
  {
    path: '/401',
    component: () => import('@/views/error-page/401.vue'),
    hidden: true,
  },
  {
    path: '/',
    component: Layout,
    redirect: '/dashboard',
    children: [
      {
        path: 'dashboard',
        component: () => import('@/views/dashboard/index.vue'),
        name: 'Dashboard',
        meta: { title: 'dashboard', bootstrapIcon: 'house-fill', noCache: false },
      },
    ],
  },

]

export const asyncRoutes = [
  { path: '/:pathMatch(.*)*', name: 'NotFound', redirect: '/404', hidden: true },
  {
    path: '/ai-assistant',
    component: Layout,
    redirect: '/ai-assistant/index',
    meta: { title: 'aiAssistant', bootstrapIcon: 'robot', permissions: ['view menu ai'] },
    children: [
      {
        path: 'index',
        component: () => import('@/views/aidata/AiAssistant.vue'),
        name: 'AI Assistant',
        meta: { title: 'aiAssistant', bootstrapIcon: 'robot', permissions: ['view menu ai'] },
      },
    ],
  },
  {
    path: '/students',
    component: Layout,
    redirect: '/students/list',
    meta: { title: 'Students', bootstrapIcon: 'mortarboard-fill', permissions: ['view menu students'] },
    children: [
      {
        path: 'list',
        component: () => import('@/views/students/StudentList.vue'),
        name: 'Students List',
        meta: { title: 'Students', bootstrapIcon: 'person-lines-fill', icon: 'person-lines-fill', permissions: ['view menu students', 'manage students'] },
      },
      {
        path: 'report/:id',
        hidden: true,
        component: () => import('@/views/students/StudentReport.vue'),
        name: 'Student Report',
        meta: { title: 'Student Report', icon: 'people', noCache: true },
      },
      {
        path: 'observations',
        name: 'student-observations',
        hidden: true,
        component: () => import('@/views/students/components/StudentObservations.vue'),
        meta: { title: 'Student Observations', icon: 'people', noCache: true }
      },
      {
        path: 'observations/create',
        name: 'create-student-observation',
        hidden: true,
        component: () => import('@/views/students/components/CreateStudentObservation.vue'),
        meta: { title: 'Create Student Observation', icon: 'people', noCache: true }
      },
      {
        path: 'observations/:id/edit',
        name: 'edit-student-observation',
        hidden: true,
        component: () => import('@/views/students/components/EditStudentObservation.vue'),
        meta: { title: 'Edit Student Observation', icon: 'people', noCache: true }
      },
      {
        path: 'observations/:id',
        name: 'view-student-observation',
        hidden: true,
        component: () => import('@/views/students/components/ViewStudentObservation.vue'),
        meta: { title: 'View Student Observation', icon: 'people', noCache: true }
      },
    ],
  },
  {
    path: '/parents',
    component: Layout,
    redirect: '/parents/list',
    meta: { title: 'Parents', bootstrapIcon: 'person-vcard-fill', permissions: ['view menu parents'] },
    children: [
      {
        path: 'list',
        component: () => import('@/views/parents/parentlist.vue'),
        name: 'Parents',
        meta: { title: 'Parents', bootstrapIcon: 'person-vcard-fill', permissions: ['view menu parents'] },
      },
    ],
  },
  {
    path: '/teacher',
    component: Layout,
    redirect: '/teacher/list',
    meta: { title: 'Teachers', bootstrapIcon: 'person-gear', permissions: ['view menu teachers'] },
    children: [
      {
        path: 'list',
        component: () => import('@/views/teachers/TeacherList.vue'),
        name: 'Teachers',
        meta: { title: 'Teachers', bootstrapIcon: 'people' },
      },
      {
        path: 'teacher-pay',
        component: () => import('@/views/teachers/TeacherPay.vue'),
        name: 'Teacher Pay',
        meta: { title: 'Pay', bootstrapIcon: 'currency-exchange', noCache: true },
      },
      {
        path: 'class-observation',
        component: () => import('@/views/teachers/TeacherObservation.vue'),
        name: 'Teacher Observation',
        meta: { title: 'Observation', bootstrapIcon: 'file-spreadsheet' },
      },
      {
        path: 'profile/:id',
        hidden: true,
        component: () => import('@/views/teachers/TeacherProfile.vue'),
        name: 'Teacher Profile',
        meta: { title: 'Profile', bootstrapIcon: 'currency-exchange', noCache: true },
      },
    ],
  },
  {
    path: '/academics',
    component: Layout,
    redirect: '/academics/list',
    meta: { title: 'Academics', bootstrapIcon: 'mortarboard-fill', permissions: ['view menu classes'] },
    children: [
      {
        path: 'sessions',
        component: () => import('@/views/academics/AcademicSessions.vue'),
        name: 'Academic Sessions',
        meta: { title: 'Sessions', bootstrapIcon: 'calendar3-range' },
      },
      {
        path: 'list',
        component: () => import('@/views/stdclasses/classlist.vue'),
        name: 'Classes',
        meta: { title: 'Classes', bootstrapIcon: 'clipboard-minus-fill' },
      },
      {
        path: 'subjects',
        component: () => import('@/views/stdclasses/subjects.vue'),
        name: 'Subjects',
        meta: { title: 'Subjects', bootstrapIcon: 'book-half' },
      },
      {
        path: 'subject_class',
        component: () => import('@/views/stdclasses/subjectToClass.vue'),
        name: 'Assign Subject',
        meta: { title: 'Assign Subject', bootstrapIcon: 'book' },
      },
      {
        path: 'syllabus',
        meta: { title: 'Syllabus', bootstrapIcon: 'person-workspace', permissions: ['view menu classes'] },
        children: [
          {
            path: 'repository',
            name: 'SyllabusSetup',
            component: () => import('@/views/syllabus/SyllabusRepository.vue'),
            meta: { title: 'Syllabus Setup' }
          },
          {
            path: 'tracking',
            name: 'SyllabusProgress',
            component: () => import('@/views/syllabus/SyllabusTrackingEntry.vue'),
            meta: { title: 'Mark Progress' }
          },
          {
            path: 'completion',
            name: 'SyllabusReport',
            component: () => import('@/views/syllabus/SyllabusCompletionTracker.vue'),
            meta: { title: 'Completion Report' }
          }
        ]
      },
    ],
  },
  {
    path: '/attendance',
    component: Layout,
    redirect: '/attendance/mark/add',
    meta: { title: 'Attendance', bootstrapIcon: 'calendar-check-fill', permissions: ['view menu attendance'] },
    children: [
      {
        path: 'mark',
        redirect: '/attendance/mark/add',
        meta: { title: 'Mark', bootstrapIcon: 'calendar-plus' },
        children: [
          {
            path: 'add',
            component: () => import('@/views/attendance/StudentAttendance.vue'),
            name: 'Students',
            meta: { title: 'Students', bootstrapIcon: 'calendar-plus' },
          },
          {
            path: 'attendance',
            component: () => import('@/views/teachers/AddAttendance.vue'),
            name: 'Teacher',
            meta: { title: 'Teacher', bootstrapIcon: 'calendar3' },
          },
        ],
      },
      {
        path: 'reports',
        redirect: '/attendance/reports/report',
        meta: { title: 'Reports', bootstrapIcon: 'calendar-plus' },
        children: [
          {
            path: 'report',
            component: () => import('@/views/attendance/AttendanceReport.vue'),
            name: 'AttendanceReport',
            meta: {
              title: 'Grand Report',
              bootstrapIcon: 'graph-up',
              permissions: ['view menu attendance']
            }
          },
          {
            path: 'students-monthly-report',
            component: () => import('@/views/attendance/StudentsAttMonthlyReport.vue'),
            name: 'Monthly/Classwise',
            meta: { title: 'Monthly/Classwise', bootstrapIcon: 'calendar3' },
          },
          {
            path: 'daily-classwise',
            component: () => import('@/views/attendance/AttReportDailyClasswise.vue'),
            name: 'Daily/Classwise',
            meta: { title: 'Daily/Classwise', bootstrapIcon: 'calendar-date-fill' },
          },
          {
            path: 'student-yearly',
            component: () => import('@/views/attendance/AttReportStudentYearly.vue'),
            name: 'Any Student',
            meta: { title: 'Any Student', bootstrapIcon: 'calendar3-range' },
          },
          {
            path: 'attendance-graph',
            component: () => import('@/views/attendance/DailyAttendanceGraph.vue'),
            name: 'AttendanceGraph',
            meta: {
              title: 'Daily Graph',
              bootstrapIcon: 'bar-chart-line-fill',
              permissions: ['view menu attendance']
            }
          },
          {
            path: 'absent-foreach-class',
            component: () => import('@/views/attendance/AbsentForeachClass.vue'),
            name: 'Absent per class',
            meta: { title: 'Absent Per Class', bootstrapIcon: 'calendar-minus-fill' },
          },
          {
            path: 'teacher-att-report',
            component: () => import('@/views/teachers/TeacherMonthlyAttReport.vue'),
            name: 'Teacher Monthly',
            meta: { title: 'Teachers Monthly', bootstrapIcon: 'calendar-check-fill' },
          },
          {
            path: 'annual-top3',
            component: () => import('@/views/attendance/AnnualAttendanceTop3.vue'),
            name: 'Annual Top 3',
            meta: { title: 'Annual Attendance', bootstrapIcon: 'trophy-fill' },
          },
        ],
      },
      {
        path: 'online-attendance',
        component: () => import('@/views/teachers/QrcodeAtt.vue'),
        name: 'Online Attendance',
        meta: { title: 'Online Attendance', bootstrapIcon: 'camera-fill', noCache: true },
      },
      {
        path: 'holidays',
        component: () => import('@/views/attendance/Holidays.vue'),
        name: 'Manage Holidays',
        meta: { title: 'Manage Holidays', bootstrapIcon: 'calendar3-range' },
      },
    ],
  },
  {
    path: '/finance',
    component: Layout,
    redirect: '/finance/accounting/dashboard',
    meta: { title: 'Finance', bootstrapIcon: 'credit-card-2-back-fill', permissions: ['view menu finance'] },
    children: [
      {
        path: 'fee',
        redirect: '/finance/fee/paidlist',
        meta: { title: 'Fee', bootstrapIcon: 'currency-dollar', permissions: ['view menu fee'] },
        children: [
          {
            path: 'paidlist',
            component: () => import('@/views/fee/paidlist.vue'),
            name: 'Paid',
            meta: { title: 'Paid', bootstrapIcon: 'diamond-fill', noCache: true },
          },
          {
            path: 'pendinglist',
            component: () => import('@/views/fee/pendinglist.vue'),
            name: 'Pending',
            meta: { title: 'Pending', bootstrapIcon: 'diamond-half', noCache: true },
          },
          {
            path: 'feetypes',
            component: () => import('@/views/fee/feetypes.vue'),
            name: 'Fee Types',
            meta: { title: 'Fee Types', bootstrapIcon: 'currency-exchange' },
          },
          {
            path: 'feevoucher',
            component: () => import('@/views/fee/FeeVoucher.vue'),
            name: 'Generate',
            meta: { title: 'Generate', bootstrapIcon: 'file-earmark-text', noCache: true },
          },
          {
            path: 'manage',
            component: () => import('@/views/fee/FeeManage.vue'),
            name: 'Manage',
            meta: { title: 'Manage', bootstrapIcon: 'list-check', noCache: true },
          },
          {
            path: 'reports',
            component: () => import('@/views/fee/FeeReports.vue'),
            name: 'Reports',
            meta: { title: 'Reports', bootstrapIcon: 'file-earmark-bar-graph', noCache: true },
          },
        ],
      },
      {
        path: 'accounting',
        redirect: '/finance/accounting/dashboard',
        meta: { title: 'Accounting', bootstrapIcon: 'calculator', permissions: ['view menu accounting'] },
        children: [
          {
            path: 'dashboard',
            component: () => import('@/views/accounting/Dashboard.vue'),
            name: 'Accounting Dashboard',
            meta: { title: 'Dashboard', bootstrapIcon: 'speedometer2', noCache: true },
          },
          {
            path: 'transactions',
            component: () => import('@/views/accounting/TransactionList.vue'),
            name: 'Transactions1',
            meta: { title: 'Transactions', bootstrapIcon: 'list-ul', noCache: true },
          },
          {
            path: 'income',
            component: () => import('@/views/accounting/IncomeForm.vue'),
            name: 'Add Income',
            meta: { title: 'Add Income', bootstrapIcon: 'plus-circle' },
          },
          {
            path: 'expense',
            component: () => import('@/views/accounting/ExpenseForm.vue'),
            name: 'Add Expense',
            meta: { title: 'Add Expense', bootstrapIcon: 'dash-circle' },
          },
        ],
      },
      {
        path: 'accounts',
        redirect: '/finance/accounts/index',
        name: 'Accounts',
        alwaysShow: true,
        meta: {
          title: 'Accounts',
          bootstrapIcon: 'people-fill',
          permissions: ['view menu accounts'],
        },
        children: [
          {
            path: 'index',
            component: () => import('@/views/accounts/Main.vue'),
            name: 'Customer',
            meta: { title: 'Accounts', bootstrapIcon: 'people', noCache: true },
          },
          {
            path: 'transactions',
            component: () => import('@/views/accounts/transactions.vue'),
            name: 'Transactions',
            meta: { title: 'Transactions', bootstrapIcon: 'wallet2', noCache: true },
          },
        ],
      },
    ],
  },
  {
    path: '/exam',
    component: Layout,
    redirect: '/exam/test',
    meta: { title: 'Assessments', bootstrapIcon: 'journal-text', permissions: ['view menu exam'], },
    children: [
      {
        path: 'exam',
        component: () => import('@/views/exam/ExamList.vue'),
        name: 'Add Exam',
        meta: { title: 'Exam', bootstrapIcon: 'clipboard2-pulse' },
      },
      {
        path: 'test',
        component: () => import('@/views/exam/TestList.vue'),
        name: 'Add Test',
        meta: { title: 'Test', bootstrapIcon: 'clipboard2-data' },
      },
      {
        path: 'index',
        component: () => import('@/views/exam/Chapters.vue'),
        name: 'Generate Test',
        meta: { title: 'Chapters', bootstrapIcon: 'book' },
      },
      {
        path: 'chapter_options/:id',
        hidden: true,
        component: () => import('@/views/exam/ChapterQuestions.vue'),
        name: 'Options',
        meta: { title: 'options', bootstrapIcon: 'journal-text', noCache: true },
      },
      {
        path: 'low-performance',
        component: () => import('@/views/exam/LowPerformance.vue'),
        name: 'Low Performance',
        meta: { title: 'Low Performance', bootstrapIcon: 'graph-down-arrow' },
      },
    ],
  },
  {
    path: '/communication',
    component: Layout,
    redirect: '/communication/queue',
    meta: { title: 'Communication', bootstrapIcon: 'chat-right-text-fill', permissions: ['view menu communication'] },
    children: [
      {
        path: 'queue',
        component: () => import('@/views/sms/Queue.vue'),
        name: 'Whatsapp Queue',
        meta: { title: 'Whatsapp Queue', bootstrapIcon: 'whatsapp' },
      },
      {
        path: 'complaints',
        component: () => import('@/views/complaint/ComplaintManagement.vue'),
        name: 'Complaints',
        meta: { title: 'Complaints', bootstrapIcon: 'exclamation-triangle-fill' },
      },
      {
        path: 'announcements',
        component: () => import('@/views/communication/AnnouncementManage.vue'),
        name: 'Announcements',
        meta: { title: 'Announcements', bootstrapIcon: 'megaphone-fill' },
      },
    ],
  },
  {
    path: '/diary',
    component: Layout,
    redirect: '/diary/manage',
    meta: { title: 'School Diary', bootstrapIcon: 'journal-bookmark-fill', permissions: ['view menu diary'] },
    children: [
      {
        path: 'manage',
        component: () => import('@/views/diary/DiaryManage.vue'),
        name: 'DiaryManage',
        meta: { title: 'School Diary', bootstrapIcon: 'journal-bookmark-fill', permissions: ['view menu diary']  },
      },
    ],
  },
  {
    path: '/timetable',
    component: Layout,
    redirect: '/timetable/generator',
    meta: { title: 'TimeTable', bootstrapIcon: 'clock-fill', permissions: ['view menu timetable'] },
    children: [
      {
        path: 'generator',
        component: () => import('@/views/timetable/TimeTable.vue'),
        name: 'Generat',
        meta: { title: 'Generate Timetable', bootstrapIcon: 'calendar3' },
      },
      {
        path: 'periods',
        component: () => import('@/views/timetable/Periods.vue'),
        name: 'Periods',
        meta: { title: 'Add/Edit Periods', bootstrapIcon: 'watch' },
      },
    ],
  },
  {
    path: '/profile',
    component: Layout,
    redirect: '/profile/edit',
    children: [
      {
        path: 'edit',
        component: () => import('@/views/users/SelfProfile.vue'),
        name: 'SelfProfile',
        meta: { title: 'userProfile', bootstrapIcon: 'person-circle' },
      },
    ],
  },
  adminRoutes,
  errorRoutes,
]

const router = createRouter({
  routes: constantRoutes,
  scrollBehavior: () => ({ top: 0 }),
  history: createWebHashHistory(),
})

export function resetRouter() {
  const asyncRouterNameArr = asyncRoutes.map((mItem) => mItem.name)
  asyncRouterNameArr.forEach((name) => {
    if (router.hasRoute(name)) {
      router.removeRoute(name)
    }
  })
}

export default router
