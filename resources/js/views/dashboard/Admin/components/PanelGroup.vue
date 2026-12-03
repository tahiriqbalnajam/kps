<template>
  <div class="dash" v-loading="loading && !loadedOnce">
    <!-- Welcome banner -->
    <div class="welcome">
      <div class="welcome-text">
        <h1>{{ greeting }}{{ firstName ? ', ' + firstName : '' }}</h1>
        <p>{{ todayLabel }} · Here is how the school is doing today.</p>
        <div class="chips">
          <span class="chip"><el-icon><Warning /></el-icon>{{ data.total_absent_students || 0 }} students absent</span>
          <span class="chip"><el-icon><Present /></el-icon>{{ birthdayCount }} birthdays</span>
          <span class="chip"><el-icon><DocumentAdd /></el-icon>{{ data.newAdmissions || 0 }} admissions this month</span>
        </div>
      </div>
      <div class="welcome-actions">
        <el-button size="large" :icon="RefreshRight" circle class="ghost" title="Refresh" @click="refreshData" />
        <el-button size="large" :icon="Plus" class="solid" @click="navigateTo('/students')">New admission</el-button>
      </div>
    </div>

    <!-- Stat cards -->
    <el-row :gutter="20">
      <el-col v-for="card in statCards" :key="card.key" :xs="24" :sm="12" :lg="6" class="col-gap">
        <el-card shadow="never" class="stat-card" :style="{ '--c': 'var(--c-' + card.color + ')' }" @click="handleCardClick(card.key)">
          <div class="stat">
            <div class="stat-icon"><el-icon><component :is="card.icon" /></el-icon></div>
            <div class="stat-body">
              <div class="stat-label">{{ card.label }}</div>
              <el-tooltip v-if="card.key === 'absent-teachers'" placement="top" :disabled="!data.absent_teachers?.length">
                <template #content>
                  <div class="teacher-tooltip">
                    <div v-for="t in data.absent_teachers" :key="t">{{ t }}</div>
                  </div>
                </template>
                <div class="stat-value">{{ card.value }}</div>
              </el-tooltip>
              <div v-else class="stat-value">{{ card.value }}</div>
              <div class="stat-sub"><b>{{ card.subStrong }}</b> {{ card.sub }}</div>
            </div>
          </div>
        </el-card>
      </el-col>
    </el-row>

    <!-- Attendance + fee -->
    <el-row :gutter="20">
      <el-col :xs="24" :lg="16" class="col-gap">
        <el-card shadow="never" class="section-card fill">
          <template #header>
            <div class="card-head">
              <span class="ttl"><span class="title-icon" style="--c: var(--c-blue)"><el-icon><TrendCharts /></el-icon></span>Student attendance</span>
              <span class="muted">Last {{ trend.length || 14 }} school days</span>
            </div>
          </template>
          <div v-if="trend.length > 1" class="chart">
            <svg :viewBox="`0 0 ${chart.W} ${chart.H}`" role="img" aria-label="Daily student attendance percentage">
              <defs>
                <linearGradient id="attLine" x1="0" x2="1"><stop offset="0" stop-color="var(--c-blue)" /><stop offset=".6" stop-color="var(--c-violet)" /><stop offset="1" stop-color="var(--c-pink)" /></linearGradient>
                <linearGradient id="attArea" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="var(--c-violet)" stop-opacity=".22" /><stop offset="1" stop-color="var(--c-blue)" stop-opacity="0" /></linearGradient>
              </defs>
              <g v-for="g in chart.grid" :key="g.v">
                <line class="grid" :x1="chart.L" :x2="chart.W - chart.R" :y1="g.y" :y2="g.y" />
                <text class="ax" :x="chart.L - 8" :y="g.y + 4" text-anchor="end">{{ g.v }}%</text>
              </g>
              <text v-for="l in chart.xLabels" :key="l.i" class="ax" :x="l.x" :y="chart.H - 6" :text-anchor="l.anchor">{{ l.t }}</text>
              <path class="area" :d="chart.area" />
              <polyline class="ln" :points="chart.points" />
              <g v-for="p in chart.dots" :key="p.i">
                <circle class="pt" :cx="p.x" :cy="p.y" r="3.5" />
                <title>{{ p.label }}: {{ p.v }}%</title>
              </g>
              <text class="end-label" :x="chart.last.x - 6" :y="chart.last.y - 10" text-anchor="end">{{ chart.last.v }}%</text>
            </svg>
          </div>
          <div v-else class="empty-state"><el-icon><TrendCharts /></el-icon><span>Attendance trend appears once attendance is marked on a few days</span></div>
        </el-card>
      </el-col>
      <el-col :xs="24" :lg="8" class="col-gap">
        <el-card shadow="never" class="section-card fill">
          <template #header>
            <div class="card-head">
              <span class="ttl"><span class="title-icon" style="--c: var(--c-green)"><el-icon><Money /></el-icon></span>Fee collection</span>
              <span class="muted">{{ fee?.month }}</span>
            </div>
          </template>
          <template v-if="fee && fee.expected > 0">
            <div class="fee-big">Rs {{ money(fee.collected) }}</div>
            <div class="muted">collected of Rs {{ money(fee.expected) }} · Rs {{ money(fee.pending) }} pending</div>
            <el-progress class="fee-main" :percentage="fee.percentage" :stroke-width="10" />
            <div class="fee-list">
              <div v-for="(c, i) in fee.classes.slice(0, 5)" :key="c.class_name" class="fee-item" :style="{ '--c': 'var(--c-' + palette[i % palette.length] + ')' }">
                <div class="top"><span><i class="dot"></i>{{ c.class_name }}</span><b>{{ c.percentage }}%</b></div>
                <el-progress :percentage="c.percentage" :show-text="false" :stroke-width="6" />
              </div>
            </div>
            <div class="muted small" v-if="fee.classes.length > 5">Showing the 5 classes with the lowest collection</div>
          </template>
          <div v-else class="empty-state"><el-icon><Money /></el-icon><span>No fee data for this month yet</span></div>
        </el-card>
      </el-col>
    </el-row>

    <!-- At-risk + today -->
    <el-row :gutter="20">
      <el-col :xs="24" :lg="16" class="col-gap">
        <el-card shadow="never" class="section-card fill">
          <template #header>
            <div class="card-head">
              <span class="ttl"><span class="title-icon" style="--c: var(--c-rose)"><el-icon><WarningFilled /></el-icon></span>Students needing attention</span>
              <el-tag v-if="data.at_risk_students?.length" type="danger" round>{{ data.at_risk_students.length }}</el-tag>
            </div>
          </template>
          <el-table v-if="data.at_risk_students?.length" :data="data.at_risk_students" max-height="340" style="width: 100%">
            <el-table-column label="Student" min-width="170">
              <template #default="{ row }">
                <div class="name-cell">
                  <el-avatar :size="30" :class="'av-' + row.type">{{ row.name?.charAt(0) }}</el-avatar>
                  <span>{{ row.name }}</span>
                </div>
              </template>
            </el-table-column>
            <el-table-column prop="class" label="Class" width="120" />
            <el-table-column label="Parent phone" min-width="140">
              <template #default="{ row }"><span class="num">{{ row.parent_phone }}</span></template>
            </el-table-column>
            <el-table-column label="Reason" min-width="190">
              <template #default="{ row }"><el-tag :type="row.type" effect="light">{{ row.reason }}</el-tag></template>
            </el-table-column>
          </el-table>
          <div v-else class="empty-state good"><el-icon><CircleCheckFilled /></el-icon><span>No students at risk. Attendance is looking good.</span></div>
        </el-card>
      </el-col>
      <el-col :xs="24" :lg="8" class="col-gap">
        <el-card shadow="never" class="section-card fill">
          <template #header>
            <div class="card-head">
              <span class="ttl"><span class="title-icon" style="--c: var(--c-amber)"><el-icon><Sunny /></el-icon></span>Today</span>
            </div>
          </template>
          <div class="today-item" style="--c: var(--c-pink)">
            <span class="today-icon"><el-icon><Avatar /></el-icon></span>
            <div class="grow">
              <div class="t">{{ data.total_absent_teachers || 0 }} teachers absent</div>
              <div class="s">{{ data.absent_teachers?.length ? data.absent_teachers.slice(0, 3).join(', ') + (data.absent_teachers.length > 3 ? ' and ' + (data.absent_teachers.length - 3) + ' more' : '') : 'Everyone is in today' }}</div>
            </div>
          </div>
          <div class="today-item" style="--c: var(--c-blue)">
            <span class="today-icon"><el-icon><Present /></el-icon></span>
            <div class="grow">
              <div class="t">{{ data.student_birthdays?.length || 0 }} student birthdays</div>
              <div class="s">{{ data.student_birthdays?.length ? data.student_birthdays.map(b => b.name + ' (' + b.class + ')').join(', ') : 'None today' }}</div>
            </div>
          </div>
          <div class="today-item" style="--c: var(--c-violet)">
            <span class="today-icon"><el-icon><Star /></el-icon></span>
            <div class="grow">
              <div class="t">{{ data.teacher_birthdays?.length || 0 }} teacher birthdays</div>
              <div class="s">{{ data.teacher_birthdays?.length ? data.teacher_birthdays.map(b => b.name).join(', ') : 'None today' }}</div>
            </div>
          </div>
          <div class="today-item" style="--c: var(--c-green)">
            <span class="today-icon"><el-icon><DocumentAdd /></el-icon></span>
            <div class="grow">
              <div class="t">{{ data.newAdmissions || 0 }} new admissions</div>
              <div class="s">This month</div>
            </div>
          </div>
        </el-card>
      </el-col>
    </el-row>

    <!-- Admissions + quick actions -->
    <el-row :gutter="20">
      <el-col :xs="24" :lg="10" class="col-gap">
        <el-card shadow="never" class="section-card fill">
          <template #header>
            <div class="card-head">
              <span class="ttl"><span class="title-icon" style="--c: var(--c-sky)"><el-icon><School /></el-icon></span>New admissions by class</span>
              <el-tag type="success" round>{{ data.newAdmissions || 0 }}</el-tag>
            </div>
          </template>
          <div v-if="admissions.length" class="adm">
            <div v-for="(a, i) in admissions" :key="a.class_name" class="adm-row" :style="{ '--c': 'var(--c-' + palette[i % palette.length] + ')' }">
              <span class="adm-name">{{ a.class_name }}</span>
              <div class="adm-track"><div class="adm-bar" :style="{ width: getAdmissionPercentage(a.count) + '%' }"></div></div>
              <b>{{ a.count }}</b>
            </div>
          </div>
          <div v-else class="empty-state"><el-icon><DocumentAdd /></el-icon><span>No new admissions this month</span></div>
        </el-card>
      </el-col>
      <el-col :xs="24" :lg="14" class="col-gap">
        <el-card shadow="never" class="section-card fill">
          <template #header>
            <div class="card-head">
              <span class="ttl"><span class="title-icon" style="--c: var(--c-indigo)"><el-icon><Promotion /></el-icon></span>Quick actions</span>
            </div>
          </template>
          <div class="quick">
            <button v-for="q in quickActions" :key="q.label" type="button" class="qa" :style="{ '--c': 'var(--c-' + q.color + ')' }" @click="navigateTo(q.to)">
              <span class="qa-icon"><el-icon><component :is="q.icon" /></el-icon></span>
              <b>{{ q.label }}</b>
              <span>{{ q.hint }}</span>
            </button>
          </div>
        </el-card>
      </el-col>
    </el-row>
  </div>
</template>

<script setup>
import Resource from '@/api/resource';
import { ref, computed, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import {
  User, Avatar, Warning, UserFilled, School, RefreshRight,
  TrendCharts, Star, Clock, Present, CircleCheck, Plus,
  DocumentAdd, WarningFilled, CircleCheckFilled, Phone,
  Money, Sunny, Promotion, Calendar, Wallet, EditPen, Bell, Postcard
} from '@element-plus/icons-vue';
import { userStore } from '@/store/user';

const router = useRouter();
let dashRes = new Resource('dashboard');

// Reactive data
const data = ref({
  total_students: 0, 
  total_absent_students: 0, 
  total_teachers: 0, 
  total_absent_teachers: 0, 
  absent_teachers: [], 
  student_birthdays: [], 
  teacher_birthdays: [], 
  newAdmissionsPerClass: [], 
  newAdmissions: 0,
  at_risk_students: [],
  attendance_trend: [],
  fee_summary: null
});
const loadedOnce = ref(false);
const useUserStore = userStore();
const palette = ['blue', 'violet', 'teal', 'orange', 'pink', 'sky', 'green', 'indigo'];

const greeting = computed(() => {
  const h = new Date().getHours();
  return h < 12 ? 'Good morning' : h < 17 ? 'Good afternoon' : 'Good evening';
});
const firstName = computed(() => (useUserStore.name || '').split(' ')[0]);
const todayLabel = new Date().toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
const birthdayCount = computed(() => (data.value.student_birthdays?.length || 0) + (data.value.teacher_birthdays?.length || 0));
const money = (n) => Math.round(Number(n) || 0).toLocaleString('en-US');
const fee = computed(() => data.value.fee_summary);
const trend = computed(() => Array.isArray(data.value.attendance_trend) ? data.value.attendance_trend : []);
// newAdmissionsPerClass comes back keyed by class id; normalise to a sorted list
const admissions = computed(() => {
  const raw = data.value.newAdmissionsPerClass;
  const list = Array.isArray(raw) ? (Array.isArray(raw[0]) ? raw[0] : raw) : Object.values(raw || {});
  return [...list].sort((a, b) => b.count - a.count);
});

const statCards = computed(() => {
  const d = data.value;
  const total = d.total_students || 0;
  const absentPct = total ? ((d.total_absent_students || 0) / total * 100).toFixed(1) + '%' : '0%';
  return [
    { key: 'students', label: 'Total students', value: animatedStudents.value.toLocaleString(), subStrong: '+' + (d.newAdmissions || 0), sub: 'admitted this month', icon: User, color: 'blue' },
    { key: 'teachers', label: 'Teachers', value: animatedTeachers.value.toLocaleString(), subStrong: Math.max(0, (d.total_teachers || 0) - (d.total_absent_teachers || 0)), sub: 'present today', icon: Postcard, color: 'violet' },
    { key: 'absent-students', label: 'Absent students', value: animatedAbsentStudents.value.toLocaleString(), subStrong: absentPct, sub: 'of enrolled', icon: Warning, color: 'orange' },
    { key: 'absent-teachers', label: 'Absent teachers', value: animatedAbsentTeachers.value.toLocaleString(), subStrong: 'Today', sub: 'hover for names', icon: UserFilled, color: 'pink' }
  ];
});

const quickActions = [
  { label: 'Students', hint: 'View and manage', icon: User, color: 'blue', to: '/students' },
  { label: 'Teachers', hint: 'Staff list', icon: Avatar, color: 'violet', to: '/teachers' },
  { label: 'Attendance', hint: 'Mark and review', icon: Calendar, color: 'teal', to: '/attendance' },
  { label: 'Fee', hint: 'Collect and track', icon: Wallet, color: 'green', to: '/finance' },
  { label: 'Exams', hint: 'Results and tests', icon: EditPen, color: 'pink', to: '/assessments' },
  { label: 'Announcements', hint: 'Notify parents', icon: Bell, color: 'orange', to: '/communication' }
];

// Attendance chart geometry (one linear scale; y range snaps to 5% steps)
const chart = computed(() => {
  const W = 640, H = 240, L = 44, R = 16, T = 18, B = 26;
  const pts = trend.value;
  const vals = pts.map(p => Number(p.percentage) || 0);
  const lo = Math.max(0, Math.floor((Math.min(...vals, 100) - 3) / 5) * 5);
  const hi = 100;
  const x = (i) => L + (pts.length > 1 ? i * (W - L - R) / (pts.length - 1) : 0);
  const y = (v) => T + (hi - v) * (H - T - B) / ((hi - lo) || 1);
  const steps = 4;
  const grid = Array.from({ length: steps + 1 }, (_, k) => {
    const v = +(lo + (hi - lo) * k / steps).toFixed(1);
    return { v, y: y(v) };
  });
  const fmt = (d) => new Date(d).toLocaleDateString('en-GB', { day: 'numeric', month: 'short' });
  const labelIdx = pts.length > 1 ? [...new Set([0, Math.round((pts.length - 1) / 3), Math.round(2 * (pts.length - 1) / 3), pts.length - 1])] : [0];
  const xLabels = labelIdx.map(i => ({ i, t: pts[i] ? fmt(pts[i].date) : '', x: x(i), anchor: i === 0 ? 'start' : i === pts.length - 1 ? 'end' : 'middle' }));
  const dots = pts.map((p, i) => ({ i, x: x(i), y: y(vals[i]), v: vals[i], label: fmt(p.date) }));
  const points = dots.map(d => d.x + ',' + d.y).join(' ');
  const area = dots.length ? `M${dots[0].x},${y(lo)} L` + dots.map(d => d.x + ',' + d.y).join(' L') + ` L${dots[dots.length - 1].x},${y(lo)} Z` : '';
  const last = dots[dots.length - 1] || { x: 0, y: 0, v: 0 };
  return { W, H, L, R, grid, xLabels, dots, points, area, last };
});

const loading = ref(false);
const activeCard = ref('');

// Animated counters
const animatedStudents = ref(0);
const animatedTeachers = ref(0);
const animatedAbsentStudents = ref(0);
const animatedAbsentTeachers = ref(0);

// Animation function
const animateCounter = (target, endValue, duration = 2000) => {
  const startTime = Date.now();
  const startValue = target.value;
  
  const animate = () => {
    const elapsed = Date.now() - startTime;
    const progress = Math.min(elapsed / duration, 1);
    
    // Easing function for smooth animation
    const easeOutQuart = 1 - Math.pow(1 - progress, 4);
    
    target.value = Math.round(startValue + (endValue - startValue) * easeOutQuart);
    
    if (progress < 1) {
      requestAnimationFrame(animate);
    }
  };
  
  requestAnimationFrame(animate);
};

// Methods
const getData = async () => {
  loading.value = true;
  try {
    const response = await dashRes.list();
    return response.data;
  } catch (error) {
    console.error('Error fetching dashboard data:', error);
    return null;
  } finally {
    loading.value = false;
  }
};

const refreshData = async () => {
  const result = await getData();
  if (result) {
    data.value = Object.assign({ attendance_trend: [], fee_summary: null }, result);
    loadedOnce.value = true;
    
    // Trigger counter animations
    animateCounter(animatedStudents, result.total_students || 0);
    animateCounter(animatedTeachers, result.total_teachers || 0, 2200);
    animateCounter(animatedAbsentStudents, result.total_absent_students || 0, 2400);
    animateCounter(animatedAbsentTeachers, result.total_absent_teachers || 0, 2600);
  }
};

const handleCardClick = (cardType) => {
  activeCard.value = activeCard.value === cardType ? '' : cardType;
  
  // Navigate to relevant pages based on card type
  switch(cardType) {
    case 'students':
      navigateTo('/students');
      break;
    case 'teachers':
      navigateTo('/teachers');
      break;
    case 'absent-students':
    case 'absent-teachers':
      navigateTo('/attendance');
      break;
  }
};

const navigateTo = (path) => {
  router.push(path);
};

const getAdmissionPercentage = (count) => {
  const maxCount = Math.max(1, ...admissions.value.map(item => item.count));
  return (count / maxCount) * 100;
};

// Lifecycle
onMounted(() => {
  refreshData();
});

// Emit events
const emit = defineEmits(['handleSetLineChartData']);
const handleSetLineChartData = (type) => {
  emit('handleSetLineChartData', type);
};
</script>

<style lang="scss" scoped>
.dash {
  .col-gap {
    margin-bottom: 20px;
  }

  // Cards lift and pick up their colour on hover
  .el-card {
    transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;

    &:hover {
      transform: translateY(-3px);
      border-color: color-mix(in srgb, var(--c, var(--el-color-primary)) 35%, transparent);
      box-shadow: 0 10px 24px -10px color-mix(in srgb, var(--c, var(--el-color-primary)) 45%, transparent);
    }
  }

  .fill {
    height: 100%;
  }

  .muted {
    color: var(--el-text-color-secondary);
    font-size: 13px;
    font-weight: 400;

    &.small {
      font-size: 12px;
      margin-top: 12px;
    }
  }
}

// ── Welcome banner
.welcome {
  position: relative;
  overflow: hidden;
  border-radius: 14px;
  padding: 24px 28px;
  margin-bottom: 20px;
  color: #fff;
  background: var(--brand-gradient);
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;

  &::after,
  &::before {
    content: '';
    position: absolute;
    border-radius: 50%;
    background: rgba(255, 255, 255, .12);
    pointer-events: none;
  }

  &::after {
    right: -60px;
    top: -90px;
    width: 280px;
    height: 280px;
  }

  &::before {
    right: 160px;
    bottom: -120px;
    width: 220px;
    height: 220px;
    background: rgba(255, 255, 255, .08);
  }

  .welcome-text {
    position: relative;
    z-index: 1;
  }

  h1 {
    margin: 0;
    font-size: 22px;
    font-weight: 600;
  }

  p {
    margin: 6px 0 14px;
    opacity: .92;
    font-size: 13.5px;
  }

  .chips {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
  }

  .chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: rgba(255, 255, 255, .18);
    border: 1px solid rgba(255, 255, 255, .28);
    padding: 5px 11px;
    border-radius: 999px;
    font-size: 12.5px;
    line-height: 1;
  }

  .welcome-actions {
    position: relative;
    z-index: 1;
    display: flex;
    gap: 10px;
  }

  .solid {
    --el-button-bg-color: #fff;
    --el-button-border-color: #fff;
    --el-button-text-color: #5b3fd6;
    --el-button-hover-bg-color: #f3f0ff;
    --el-button-hover-border-color: #f3f0ff;
    --el-button-hover-text-color: #5b3fd6;
    font-weight: 600;
  }

  .ghost {
    --el-button-bg-color: rgba(255, 255, 255, .15);
    --el-button-border-color: rgba(255, 255, 255, .35);
    --el-button-text-color: #fff;
    --el-button-hover-bg-color: rgba(255, 255, 255, .28);
    --el-button-hover-border-color: rgba(255, 255, 255, .5);
    --el-button-hover-text-color: #fff;
  }
}

// ── Stat cards
.stat-card {
  cursor: pointer;
  border-top: 3px solid var(--c) !important;
  background: linear-gradient(135deg, color-mix(in srgb, var(--c) 11%, var(--el-bg-color)) 0%, var(--el-bg-color) 70%);

  .stat {
    display: flex;
    align-items: center;
    gap: 16px;
  }

  .stat-icon {
    width: 50px;
    height: 50px;
    border-radius: 12px;
    display: grid;
    place-items: center;
    font-size: 23px;
    background: var(--c);
    color: #fff;
    box-shadow: 0 6px 14px -6px var(--c);
    transition: transform .25s ease;
    flex: none;
  }

  &:hover .stat-icon {
    transform: scale(1.1) rotate(-4deg);
  }

  .stat-label {
    color: var(--el-text-color-secondary);
    font-size: 13px;
  }

  .stat-value {
    font-size: 26px;
    font-weight: 600;
    margin-top: 2px;
    font-variant-numeric: tabular-nums;
    line-height: 1.2;
  }

  .stat-sub {
    font-size: 12px;
    color: var(--el-text-color-secondary);
    margin-top: 2px;

    b {
      color: var(--c);
      font-weight: 600;
    }
  }
}

.teacher-tooltip {
  line-height: 1.6;
}

// ── Section cards
.card-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
}

.ttl {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  font-weight: 600;
  font-size: 15px;
  transition: color .2s;
}

.section-card:hover .title-icon {
  background: var(--c);
  color: #fff;
}

.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  padding: 32px 12px;
  color: var(--el-text-color-secondary);
  text-align: center;
  font-size: 13px;

  .el-icon {
    font-size: 30px;
    color: var(--el-text-color-placeholder);
  }

  &.good .el-icon {
    color: var(--c-green);
  }
}

// ── Chart
.chart svg {
  width: 100%;
  height: auto;
  display: block;

  .grid { stroke: var(--el-border-color-lighter); }
  .ax { fill: var(--el-text-color-secondary); font-size: 11px; font-family: var(--el-font-family); }
  .area { fill: url(#attArea); }
  .ln { fill: none; stroke: url(#attLine); stroke-width: 2.5; stroke-linejoin: round; stroke-linecap: round; }
  .pt { fill: var(--el-bg-color); stroke: var(--c-violet); stroke-width: 2; }
  .end-label { fill: var(--el-text-color-primary); font-size: 12px; font-weight: 600; font-family: var(--el-font-family); }
}

// ── Fee
.fee-big {
  font-size: 26px;
  font-weight: 600;
  color: var(--c-green);
  font-variant-numeric: tabular-nums;
}

.fee-main {
  margin-top: 14px;

  :deep(.el-progress-bar__inner) {
    background: linear-gradient(90deg, var(--c-green), var(--c-teal));
  }

  :deep(.el-progress__text) {
    color: var(--c-green);
    font-weight: 600;
  }
}

.fee-list {
  margin-top: 20px;
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.fee-item {
  .top {
    display: flex;
    justify-content: space-between;
    font-size: 13px;
    margin-bottom: 6px;

    b {
      color: var(--c);
      font-weight: 600;
      font-variant-numeric: tabular-nums;
    }
  }

  .dot {
    display: inline-block;
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: var(--c);
    margin-right: 8px;
  }

  :deep(.el-progress-bar__inner) {
    background: var(--c);
  }
}

// ── At-risk table
.name-cell {
  display: flex;
  align-items: center;
  gap: 10px;

  .el-avatar {
    color: #fff;
    font-weight: 600;
    background: var(--c-blue);
    flex: none;
  }

  .av-danger { background: var(--c-rose); }
  .av-warning { background: var(--c-amber); }
}

.num {
  font-variant-numeric: tabular-nums;
}

// ── Today list
.today-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 0;
  border-bottom: 1px solid var(--el-border-color-lighter);
  transition: padding-left .2s;

  &:first-child { padding-top: 0; }
  &:last-child { border-bottom: 0; padding-bottom: 0; }
  &:hover { padding-left: 6px; }

  .today-icon {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    display: grid;
    place-items: center;
    font-size: 17px;
    flex: none;
    background: color-mix(in srgb, var(--c) 14%, transparent);
    color: var(--c);
  }

  .grow { flex: 1; min-width: 0; }
  .t { font-weight: 500; font-size: 14px; }
  .s { font-size: 12px; color: var(--el-text-color-secondary); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
}

// ── Admissions bars
.adm {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.adm-row {
  display: grid;
  grid-template-columns: 110px 1fr 28px;
  gap: 12px;
  align-items: center;
  font-size: 13px;

  .adm-name {
    color: var(--el-text-color-regular);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .adm-track {
    height: 8px;
    border-radius: 4px;
    background: var(--el-fill-color-light);
    overflow: hidden;
  }

  .adm-bar {
    height: 100%;
    border-radius: 4px;
    background: var(--c);
    transition: width .6s ease;
  }

  b {
    text-align: right;
    font-variant-numeric: tabular-nums;
  }
}

// ── Quick actions
.quick {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 12px;
}

.qa {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 6px;
  padding: 14px;
  border: 1px solid var(--el-border-color-lighter);
  background: var(--el-bg-color);
  border-radius: 10px;
  cursor: pointer;
  text-align: left;
  font: inherit;
  color: var(--el-text-color-primary);
  transition: border-color .2s, background .2s, transform .2s;

  &:hover {
    border-color: var(--c);
    background: color-mix(in srgb, var(--c) 7%, var(--el-bg-color));
    transform: translateY(-2px);

    .qa-icon {
      background: var(--c);
      color: #fff;
    }
  }

  .qa-icon {
    width: 34px;
    height: 34px;
    border-radius: 9px;
    display: grid;
    place-items: center;
    font-size: 17px;
    background: color-mix(in srgb, var(--c) 14%, transparent);
    color: var(--c);
    transition: background .2s, color .2s;
  }

  b {
    font-size: 13.5px;
    font-weight: 600;
  }

  span:last-child {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }
}

@media (max-width: 768px) {
  .welcome {
    padding: 20px;
  }

  .quick {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
</style>
