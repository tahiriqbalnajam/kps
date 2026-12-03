<template>
  <div class="app-container">
    <FilterBar>
      <el-select v-model="query.filtercol" placeholder="Search by" style="width: 130px">
        <el-option v-for="filter in filtercol" :key="filter.col" :label="upperFirst(filter.display)" :value="filter.col" />
      </el-select>
      <el-input
        v-model="query.keyword"
        placeholder="Search students"
        class="fb-search"
        prefix-icon="Search"
        clearable
        @input="debounceInput"
      />
      <el-tree-select
        v-model="query.stdclass"
        check-strictly
        :data="classes"
        placeholder="All classes"
        clearable
        @change="handleFilter"
      />
      <el-select
        v-model="query.morefilters"
        multiple
        placeholder="More filters"
        class="fb-wide"
        collapse-tags
        collapse-tags-tooltip
        @change="handleFilter"
      >
        <el-option label="Male" value="gender_male"/>
        <el-option label="Female" value="gender_female"/>
        <el-option label="Orphan" value="is_orphan"/>
        <el-option label="PEF pending" value="pef_admission_pending"/>
        <el-option label="PEF done" value="pef_admission_done"/>
        <el-option label="Nadra pending" value="nadra_pending"/>
        <el-option label="Age under 5" value="under_five"/>
        <el-option label="Disabled" value="view_inactive"/>
      </el-select>
      <template #actions>
        <el-button icon="Download" :loading="downloadLoading" @click="handleDownload">Export</el-button>
        <el-button type="primary" icon="Plus" @click="addStudentFunc()">Add student</el-button>
      </template>
    </FilterBar>

    <!-- Success Alert -->
    <el-alert 
      title="Records updated successfully!" 
      type="success" 
      v-if="alertRec"
      show-icon
      :closable="true"
      @close="alertRec = false"
      class="success-alert"
    />

    <!-- Student Table Card -->
    <el-card class="table-card" shadow="never">
      <transition name="el-fade-in">
        <div v-if="multiStudentOption.multiStudent.length" class="bulk-bar">
          <span class="bulk-count"><el-icon><Select /></el-icon>{{ multiStudentOption.multiStudent.length }} selected</span>
          <el-button size="small" class="b-amber" icon="Sort" @click="dialogVisible = true">Change class</el-button>
          <el-button size="small" class="b-violet" icon="Promotion" @click="promoteDialogVisible = true">Promote to session</el-button>
          <el-button size="small" class="b-blue" icon="Download" :loading="downloadLoading" @click="handleDownload">Export</el-button>
        </div>
      </transition>
  <el-table
          :data="list"
          height="600"
          style="width: 100%"
          v-loading="listloading"
          @selection-change="handleSelectionChange"
          :table-layout="auto"
          size="small"
        >
        <el-table-column type="selection" width="55" />
        <el-table-column label="Roll #" prop="roll_no" width="80">
          <template #default="scope">
            <el-input
              v-if="editRollId === scope.row.id"
              v-model="editRollValue"
              size="small"
              :ref="(el) => { rollInputRef = el; }"
              @blur="saveRollNo(scope.row)"
              @keyup.enter="saveRollNo(scope.row)"
              @keyup.esc="cancelRollEdit"
            />
            <span v-else @click="startEditRoll(scope.row)" class="editable-cell" title="Click to edit">{{ scope.row.roll_no || '-' }}<el-icon class="pen"><EditPen /></el-icon></span>
          </template>
        </el-table-column>
        <el-table-column label="Adm #" prop="adminssion_number" min-width="100">
          <template #default="scope">
            <el-badge is-dot class="item" v-if="scope.row.action_required == 'Yes'">
              <el-popover trigger="hover" placement="top">
                <p>Action: {{ scope.row.action_details }}</p>
                <template #reference>
                  {{ scope.row.adminssion_number }}
                </template>
              </el-popover>
            </el-badge>
            <template v-else>
              <el-input
                v-if="isEditing(scope.row.id, 'adminssion_number')"
                v-model="editCell.value"
                size="small"
                :ref="(el) => { cellInputRef = el; }"
                @blur="saveCell(scope.row)"
                @keyup.enter="saveCell(scope.row)"
                @keyup.esc="cancelCell"
              />
              <span v-else @click="startEdit(scope.row, 'adminssion_number', scope.row.adminssion_number)" class="editable-cell" title="Click to edit">{{ scope.row.adminssion_number }}<el-icon class="pen"><EditPen /></el-icon></span>
            </template>
          </template>
        </el-table-column>
        <el-table-column label="Name" prop="" min-width="180">
          <template #default="scope">
            <el-popover trigger="hover" placement="top">
              <p>B Form# {{ scope.row.b_form }}</p>
              <template #reference>
                <a class="name-cell" :href="'#/students/report/'+ scope.row.id">
                  <span>{{ scope.row.name }}</span>
                </a>
              </template>
            </el-popover>
          </template>
        </el-table-column>
        <el-table-column label="Parent" prop="parents.name" />
        <el-table-column label="Phone" prop="parents.phone">
          <template #default="scope">
            <el-input
              v-if="isEditing(scope.row.id, 'parents.phone')"
              v-model="editCell.value"
              size="small"
              :ref="(el) => { cellInputRef = el; }"
              @blur="saveCell(scope.row)"
              @keyup.enter="saveCell(scope.row)"
              @keyup.esc="cancelCell"
            />
            <span v-else @click="startEdit(scope.row, 'parents.phone', scope.row.parents?.phone)" class="editable-cell" title="Click to edit">{{ scope.row.parents?.phone }}<el-icon class="pen"><EditPen /></el-icon></span>
          </template>
        </el-table-column>
        <el-table-column label="Class">
          <template #default="scope">
            {{ scope.row.stdclasses?.name }}<span v-if="scope.row.section?.name" class="section-text"> - {{ scope.row.section.name }}</span>
          </template>
        </el-table-column>
        <el-table-column label="Fee" prop="monthly_fee">
          <template #default="scope">
            <el-input
              v-if="isEditing(scope.row.id, 'monthly_fee')"
              v-model="editCell.value"
              size="small"
              :ref="(el) => { cellInputRef = el; }"
              @blur="saveCell(scope.row)"
              @keyup.enter="saveCell(scope.row)"
              @keyup.esc="cancelCell"
            />
            <span v-else @click="startEdit(scope.row, 'monthly_fee', scope.row.monthly_fee)" class="editable-cell" title="Click to edit">{{ scope.row.monthly_fee }}<el-icon class="pen"><EditPen /></el-icon></span>
          </template>
        </el-table-column>
        <el-table-column
          label="DOB"
          prop="dob"
          width="190"
        >
          <template #header>
            <div class="dob-filter">
              <span class="dob-filter-label">DOB</span>
              <div class="dob-filter-box">
                <el-date-picker
                  v-model="dobDateRange"
                  type="daterange"
                  size="small"
                  placeholder="Filter by date range"
                  start-placeholder="From"
                  end-placeholder="To"
                  format="DD/MM/YYYY"
                  value-format="YYYY-MM-DD"
                  class="dob-date-picker"
                  @change="handleDOBFilter"
                  clearable
                />
              </div>
            </div>
          </template>
          <template #default="scope">
            {{ dateformat(scope.row.dob)}}
          </template>
        </el-table-column>
        <el-table-column label="Actions" align="right" fixed="right" width="150">
          <template #default="scope">
            <el-dropdown split-button type="primary" trigger="click" @click="payFee(scope.row.id, scope.row.name)" size="small" @command="handleCommand">
              <el-icon style="margin-right: 4px"><Money /></el-icon>Pay fee
              <template #dropdown>
                <el-dropdown-menu class="student-actions-menu">
                  <div class="act-group">Student</div>
                  <el-dropdown-item class="i-green" icon="Tickets" :command="'feedetail~'+scope.row.id">Fee details</el-dropdown-item>
                  <el-dropdown-item class="i-blue" icon="Edit" :command="'edit~'+scope.row.id">Edit student</el-dropdown-item>
                  <el-dropdown-item class="i-violet" icon="MagicStick" :command="'aireport~'+scope.row.id">AI progress report</el-dropdown-item>
                  <div class="act-group">Certificates</div>
                  <el-dropdown-item class="i-sky" icon="Document" :command="'admission~'+scope.row.id">Admission certificate</el-dropdown-item>
                  <el-dropdown-item class="i-amber" icon="Medal" :command="'certificat~'+scope.row.id">Character certificate</el-dropdown-item>
                  <el-dropdown-item class="i-orange" icon="DocumentChecked" :command="'schoolleaving~'+scope.row.id">School leaving certificate</el-dropdown-item>
                  <div class="act-group">Attendance</div>
                  <el-dropdown-item class="i-teal" icon="Postcard" :command="'qrcode~'+scope.row.id">ID / attendance card (QR)</el-dropdown-item>
                  <el-dropdown-item class="i-rose danger" icon="Delete" divided :command="'delete~'+scope.row.id">Delete student</el-dropdown-item>
                </el-dropdown-menu>
              </template>
            </el-dropdown>
          </template>
        </el-table-column>
      </el-table>
      <el-pagination
        v-show="total>0"
        v-model:current-page="query.page"
        v-model:page-size="query.limit"
        :page-sizes="pageSizes"
        :disabled="disabled"
        background
        layout="total, sizes, prev, pager, next, jumper"
        :total="total"
        @size-change="handleSizeChange"
        @current-change="handleCurrentChange"
      />
    </el-card>
    
    <el-dialog
      title="Change Class"
      :modelValue="dialogVisible"
      width="30%">
      <span>Enter Class Name</span>
      <el-select v-model="multiStudentOption.changeClass" placeholder="Select">
        <el-option
          v-for="item in classes"
          :key="item.id"
          :label="item.name"
          :value="item.id">
        </el-option>
      </el-select>
      <span slot="footer" class="dialog-footer">
        <el-button @click="dialogVisible = false">Cancel</el-button>
        <el-button :disabled="multiStudentOption.changeClass == ''" type="primary" @click="changeClass()" >Change Class</el-button>
      </span>
    </el-dialog>
    <!-- Promote Students Dialog -->
    <el-dialog
      v-model="promoteDialogVisible"
      title="Promote Students to Session"
      width="480px"
      :close-on-click-modal="false"
    >
      <div style="margin-bottom: 12px; color: #606266; font-size: 13px;">
        <strong>{{ multiStudentOption.multiStudent.length }}</strong> student(s) selected.
        After promotion their <em>session</em> will change. Their class stays the same unless you select a new one below.
      </div>

      <el-form label-position="top" style="margin-top: 8px;">
        <el-form-item label="Target Session" required>
          <el-select
            v-model="promoteForm.targetSession"
            placeholder="Select target session..."
            style="width: 100%"
          >
            <el-option
              v-for="s in availableSessions"
              :key="s.id"
              :label="s.name"
              :value="s.id"
            >
              <span>{{ s.name }}</span>
              <el-tag v-if="s.is_active" size="small" type="success" style="margin-left: 8px;">Active</el-tag>
            </el-option>
          </el-select>
        </el-form-item>

        <el-form-item label="New Class / Group (optional — leave blank to keep existing)">
          <el-tree-select
            check-strictly
            v-model="promoteForm.targetClassOrSection"
            :data="classes"
            placeholder="Keep existing class"
            clearable
            style="width: 100%"
          />
        </el-form-item>
      </el-form>

      <template #footer>
        <el-button @click="promoteDialogVisible = false">Cancel</el-button>
        <el-button
          type="primary"
          :loading="promoteLoading"
          :disabled="!promoteForm.targetSession"
          @click="handlePromote"
        >
          Promote
        </el-button>
      </template>
    </el-dialog>

    <add-student  v-if="addstudentpop" :addeditstudentprop="addstudentpop" :stdid="stdid" @closeAddStudent="closeAddStudent()"/>
    <admission-certificate  v-if="openadmitcert" :openadmitcert="openadmitcert" :stdid="stdid" @closeAdmitCert="closeAdmitCert()"/>
    <pay-fee v-if="openpayfee" :openpayfee="openpayfee" :stdid="stdid" @donePayFee="donePayFee" />
    <fee-detail v-if="openfeedetail" :openfeedetail="openfeedetail" :stdid="studentid" @doneFeeDetail="doneFeeDetail" />
    <character-certificate  v-if="showcharactercertificate" :showcharactercertificate="showcharactercertificate" :stdid="studentid" @closeCharacterCertificate="doneCharacterCertificate" />
    <school-leaving-certificate  v-if="showschoolleavingcertificate" :showschoolleavingcertificate="showschoolleavingcertificate" :stdid="studentid" @closeSchoolLeavingCertificate="doneSchoolLeavingCertificate" />
    <fee-print v-if="openfeeprint" :feeid="feeid" :openfeeprint="openfeeprint" @doneFeePrint="doneFeePrint" />
    <student-idcard v-if="showIDCard"
      :showcardprop="showIDCard"
      @closeIdcard="closeIdcard"
      :stdid="studentid" />

    <student-progress-report
      v-if="progressReportStudentId"
      v-model="showProgressReport"
      :student-id="progressReportStudentId"
    />
  </div>
</template>
<script>
import {
  User,
  UserFilled,
  Document,
  Edit,
  Message,
  Search,
  Star,
  ArrowDown,
  Download,
  Sort,
  Promotion,
} from '@element-plus/icons-vue'
import moment from 'moment';
import { debounce } from 'lodash';
import Pagination from '@/components/Pagination/index.vue';
import Resource from '@/api/resource';
import PayFee from '@/views/fee/component/PayFee.vue';
import FeePrint from '@/views/fee/component/FeePrint.vue';
import FeeDetail from '@/views/fee/component/FeeDetail.vue';
import CharacterCertificate from '@/views/students/StudentCharacterCertificate.vue';
import SchoolLeavingCertificate from '@/views/students/SchoolLeavingCertificate.vue';
import AddStudent from '@/views/students/AddStudent.vue';
import StudentIdcard from '@/views/students/components/StudentIdcard.vue';
import AdmissionCertificate from '@/views/students/components/AdmissionCertificate.vue';
import StudentProgressReport from '@/views/students/StudentProgressReport.vue';
import { editClass, exportStudent, promoteStudents } from '@/api/student.js'; // Ensure exportStudent is imported
import HeadControls from '@/components/HeadControls.vue';
import { loadSessionState, saveSessionState } from '@/utils/session-state';
const student = new Resource('students');
const classes = new Resource('classes');
const parents = new Resource('parents');
import { sessionStore } from '@/store/session'

// Search, filters and pagination are remembered for the browser tab, so they
// survive this page being re-created (its tab closed, "Refresh", a reload),
// not just switching menus while the page is kept alive.
const LIST_STATE_KEY = 'students-list:state';
const SEARCH_COLUMNS = [
  { col: 'adminssion_number', display: 'adminssion_number' },
  { col: 'roll_no', display: 'Roll No.' },
  { col: 'name', display: 'Student Name' },
  { col: 'parent_name', display: 'Parent Name' },
  { col: 'parent_phone', display: 'Phone#' },
  { col: 'all', display: 'All' },
];
const PAGE_SIZES = [10, 15, 20, 30, 50, 100];
function loadListState() {
  const s = loadSessionState(LIST_STATE_KEY, {
    page: 1, limit: 15, filtercol: 'name', keyword: '', stdclass: '', morefilters: [], dob: null,
  });
  return {
    page: Number.isInteger(s.page) && s.page > 0 ? s.page : 1,
    limit: PAGE_SIZES.includes(s.limit) ? s.limit : 15,
    filtercol: SEARCH_COLUMNS.some(c => c.col === s.filtercol) ? s.filtercol : 'name',
    keyword: s.keyword,
    stdclass: s.stdclass,
    morefilters: s.morefilters.filter(f => typeof f === 'string'),
    dob: Array.isArray(s.dob) && s.dob.length === 2 && s.dob.every(d => typeof d === 'string') ? s.dob : null,
  };
}
export default {
  name: 'StudentList',
  components: { Pagination, AddStudent, PayFee, FeePrint, FeeDetail, HeadControls, CharacterCertificate,
                SchoolLeavingCertificate, AdmissionCertificate, StudentIdcard, Promotion, StudentProgressReport },
  directives: { },
  filters: {
    
  },
  data() {
    const saved = loadListState();
    return {
      showIDCard: false,
      downloadLoading: false,
      stdid: null,
      studentid: null,
      list: null,
      addparentpop: false,
      addstdclasspop: false,
      openpayfee: false,
      openfeeprint: false,
      openfeedetail: false,
      listloading: false,
      // [] not null: el-tree-select calls data.concat() before classes load
      classes: [],
      addstudentpop: false,
      search: '',
      total: 0,
      loading: true,
      downloading: false,
      dialogVisible: false,
      alertRec: false,
      showcharactercertificate: false,
      showschoolleavingcertificate: false,
      openadmitcert: false,
      multiStudentOption:{
        multiStudent: [],
        changeClass: "",
      },
      promoteDialogVisible: false,
      promoteLoading: false,
      promoteForm: {
        targetSession: null,
        targetClassOrSection: null,
      },
      filtercol: SEARCH_COLUMNS,
      pageSizes: PAGE_SIZES,
      query: {
        page: saved.page,
        limit: saved.limit,
        filter: {},
        filtercol: saved.filtercol,
        keyword: saved.keyword,
        stdclass: saved.stdclass,
        morefilters: saved.morefilters,
      },
      dobDateRange: saved.dob,
      editRollId: null,
      editRollValue: '',
      rollInputRef: null,
      editCell: { rowId: null, field: null, value: '' },
      cellInputRef: null,
      showProgressReport: false,
      progressReportStudentId: null,
    };
  },
  computed: {
    currentSessionId() {
      return sessionStore().currentSessionId
    },
    availableSessions() {
      return sessionStore().sessions
    },
    // What loadListState() restores; saved whenever any of it changes.
    listState() {
      const { page, limit, filtercol, keyword, stdclass, morefilters } = this.query
      return { page, limit, filtercol, keyword, stdclass, morefilters: [...morefilters], dob: this.dobDateRange }
    },
  },
  watch: {
    currentSessionId() { this.getList() },
    listState(state) { saveSessionState(LIST_STATE_KEY, state) },
  },
  created() {
    this.getList();
    this.getClasses();
  },
  methods: {
    startEditRoll(row) {
      this.editRollId = row.id;
      this.editRollValue = row.roll_no ?? '';
      this.$nextTick(() => {
        this.rollInputRef?.focus();
      });
    },
    async saveRollNo(row) {
      if (this.editRollId === null) return;
      const rowId = row.id;
      const value = this.editRollValue;
      this.editRollId = null;
      this.editRollValue = '';
      try {
        await student.update(rowId, { roll_no: value });
        row.roll_no = value;
        this.$message.success('Roll number updated.');
      } catch (e) {
        this.$message.error('Failed to save roll number.');
      }
    },
    cancelRollEdit() {
      this.editRollId = null;
      this.editRollValue = '';
    },
    isEditing(rowId, field) {
      return this.editCell.rowId === rowId && this.editCell.field === field;
    },
    startEdit(row, field, value) {
      this.editCell = { rowId: row.id, field, value: value ?? '' };
      this.$nextTick(() => this.cellInputRef?.focus());
    },
    async saveCell(row) {
      if (this.editCell.rowId === null) return;
      const { field, value } = this.editCell;
      this.editCell = { rowId: null, field: null, value: '' };
      try {
        if (field === 'parents.phone') {
          await parents.update(row.parents.id, { phone: value });
          row.parents.phone = value;
        } else {
          await student.update(row.id, { [field]: value });
          row[field] = value;
        }
        this.$message.success('Updated.');
      } catch (e) {
        this.$message.error('Failed to save.');
      }
    },
    cancelCell() {
      this.editCell = { rowId: null, field: null, value: '' };
    },
    async handleSizeChange (val) {
      console.log(`每页 ${val} 条`);
      this.query.limit = val
      await this.getList()
    },
    async handleCurrentChange (val) {
      this.query.page = val
      await this.getList()
    },
    upperFirst(txt) {
      if (txt) {
        return txt.charAt(0).toUpperCase() + txt.slice(1)
      }
    },
    dateformat: (date) => {
      return (!date) ? '' : moment(date).format('DD MMM, YYYY');
    },
    handleDOBFilter() {
      // Apply DOB date range filter and refresh the list from page 1
      this.query.page = 1;
      this.getList();
    },
    handleCommand(command) {
      console.log(command);
      let info = command.split('~');
      const method = info[0];
      const id = info[1];

      if (method == 'feedetail') {
        this.showFeeDetails(id);
      }
      if (method == 'edit') {
        this.handleEdit(id);
      }
      if (method == 'admission') {
        //this.openAdmissionCert(id);
        this.openadmitcert = true;
        this.stdid = id;
      }

      if (method == 'delete') {
        this.handleDelete(id);
      }
      if (method == 'certificat') {
        this.showCharacterCertificate(id);
      }
      if (method == 'schoolleaving') {
        this.SchoolLeavingCertificate(id);
      }
      if (method == 'qrcode') {
        this.generateStudentQRCode(id);
      }
      if (method == 'aireport') {
        this.progressReportStudentId = id;
        this.showProgressReport = true;
      }
    },
    debounceInput: debounce(function (e) {
      this.query.page = 1;
      this.getList();
    }, 500),
    async getList() {
      this.listloading = true;
      const filterKey = this.query.filtercol;
      const filterValue = this.query.keyword;
      
      // Initialize filter object
      this.query.filter = {
        [filterKey]: filterValue,
      };
      
      // Process stdclass value to extract class_id or section_id
      if (this.query.stdclass) {
        const selectedValue = this.query.stdclass.toString();
        
        if (selectedValue.startsWith('class_')) {
          // Extract class ID from class_X format
          const classId = selectedValue.split('_')[1];
          this.query.filter['stdclass'] = classId;
        } else if (selectedValue.startsWith('section_')) {
          // Extract section ID from section_X format
          const sectionId = selectedValue.split('_')[1];
          this.query.filter['section_id'] = sectionId;
        }
      }
      
      // Process additional filters
      if(this.query.morefilters.length > 0) {
        this.query.morefilters.forEach(filter => {
          if(filter == 'gender_male')
            this.query.filter['gender'] = 'Male';
          else if(filter == 'gender_female')
            this.query.filter['gender'] = 'Female';
          else if(filter == 'pef_admission_done')
            this.query.filter['pef_admission'] = 'Yes';
          else if(filter == 'pef_admission_pending')
            this.query.filter['pef_admission'] = 'No';
          else if(filter == 'under_five')
            this.query.filter['age_less_than'] = '5';
          else if(filter == 'view_inactive')
            this.query.filter['status'] = 'disable';
          else 
            this.query.filter[filter] = 'Yes';
        });
      }
      
      // Process DOB date range filter
      if (this.dobDateRange && this.dobDateRange.length === 2) {
        this.query.filter['dob_from'] = this.dobDateRange[0];
        this.query.filter['dob_to'] = this.dobDateRange[1];
      }
      
      if (this.currentSessionId) this.query.filter['session_id'] = this.currentSessionId
      const { data } = await student.list(this.query);
      this.listloading = false;
      this.list = data.students.data;
      this.total = data.students.total;
    },

    async getClasses() {
      let query = {
        include: 'sections'
      };
      const{ data } = await classes.list(query);
      // Transform the classes data to include class and section hierarchy for tree select
      this.classes = data.classes.data.map(classItem => {
        // Create the parent class node
        const classNode = {
          value: `class_${classItem.id}`,
          label: `${classItem.name}`,
          id: classItem.id,
          type: 'class',
          name: classItem.name,
          students_count: classItem.students_count,
          males_count: classItem.males_count,
          females_count: classItem.females_count
        };
        
        // Add children if there are sections
        if (classItem.sections && classItem.sections.length > 0) {
          classNode.children = classItem.sections.map(section => ({
            value: `section_${section.id}`,
            label: `${section.name}`,
            id: section.id,
            type: 'section',
            class_id: classItem.id,
            name: section.name,
            students_count: section.students_count,
            males_count: section.males_count,
            females_count: section.females_count
          }));
        }
        
        return classNode;
      });

      // A remembered class/section filter that no longer exists (deleted or
      // disabled since) would show a raw "class_5" and an empty list: drop it.
      const sel = this.query.stdclass;
      if (sel && !this.classes.some(c => c.value === sel || c.children?.some(s => s.value === sel))) {
        this.query.stdclass = '';
        this.query.page = 1;
        this.getList();
      }
    },
    closeAddStudent() {
      this.addstudentpop = !this.addstudentpop;
      this.stdid = null;
      this.getList();
    },
    handleFilter() {
      // A new filter set starts from page 1 (page 5 of the old results may
      // not exist in the new ones)
      this.query.page = 1;
      this.getList();
    },
    handleEdit(id) {
      this.stdid = id;
      this.addstudentpop = true;
    },
    addStudentFunc() {
      this.addstudentpop = true;
    },
    openAdmissionCert() {
      this.openadmitcert = true;
    },
    closeAdmitCert() {
      this.openadmitcert = false;
    },
    payFee(id, name) {
      this.stdid = id;
      this.openpayfee = true;
    },
    doneFeePrint() {
      this.openfeeprint = null;
    },
    donePayFee(data) {
      this.getList();
      this.openpayfee = false;
      if (data.print) {
        this.openfeeprint = true;
        this.feeid = data.feeid;
      }
    },
    doneFeeDetail() {
      this.openfeedetail = false;
    },
    handleSelectionChange(val) {
      this.multiStudentOption.multiStudent = val.map(prod => prod.id);
    },
    changeClass(){
      this.loadingprice = true;
      editClass(this.multiStudentOption);
      this.loadingprice = false;
      this.dialogVisible = false;
      this.alertRec = true;
      this.getList();
    },
    showCharacterCertificate(id) {
      this.showcharactercertificate = true;
      this.studentid = id;
    },
    SchoolLeavingCertificate(id) {
      this.showschoolleavingcertificate = true;
      this.studentid = id;
    },
    doneCharacterCertificate() {
      this.showcharactercertificate = false;
    },
    doneSchoolLeavingCertificate() {
      this.showschoolleavingcertificate = false;
    },
    async handleDownload() {
      if (this.total === 0) {
        this.$message({
          message: 'No data to export.',
          type: 'info'
        });
        return;
      }
      this.downloadLoading = true;
      try {
        const exportParams = {};

        // Main filter: filtercol and keyword
        if (this.query.filtercol && this.query.keyword !== undefined && this.query.keyword !== null && this.query.keyword !== '') {
          if (this.query.filtercol === 'all') {
             exportParams[`filter[all]`] = this.query.keyword;
          } else {
             exportParams[`filter[${this.query.filtercol}]`] = this.query.keyword;
          }
        }

        // Class/Section filter
        if (this.query.stdclass) {
          const selectedValue = this.query.stdclass.toString();
          if (selectedValue.startsWith('class_')) {
            const classId = selectedValue.split('_')[1];
            exportParams['filter[stdclass]'] = classId; 
          } else if (selectedValue.startsWith('section_')) {
            const sectionId = selectedValue.split('_')[1];
            exportParams['filter[section_id]'] = sectionId; 
          }
        }

        // More filters
        if (this.query.morefilters && this.query.morefilters.length > 0) {
          this.query.morefilters.forEach(filter => {
            if (filter === 'gender_male') exportParams['filter[gender]'] = 'Male';
            else if (filter === 'gender_female') exportParams['filter[gender]'] = 'Female';
            else if (filter === 'is_orphan') exportParams['filter[is_orphan]'] = 'Yes'; 
            else if (filter === 'pef_admission_done') exportParams['filter[pef_admission]'] = 'Yes';
            else if (filter === 'pef_admission_pending') exportParams['filter[pef_admission]'] = 'No';
            else if (filter === 'nadra_pending') exportParams['filter[nadra_b_form_verified]'] = 'No'; 
            else if (filter === 'under_five') exportParams['filter[age_less_than]'] = '5'; 
            else if (filter === 'view_inactive') exportParams['filter[status]'] = 'disable'; 
          });
        }

        // DOB date range filter
        if (this.dobDateRange && this.dobDateRange.length === 2) {
          exportParams['filter[dob_from]'] = this.dobDateRange[0];
          exportParams['filter[dob_to]'] = this.dobDateRange[1];
        }
        
        console.log('Export Parameters being sent:', exportParams); // Debug log
        
        exportStudent(exportParams) // Pass the constructed exportParams
          .then(response => {
            const blob = new Blob([response], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
            const url = window.URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.setAttribute('download', `students_${moment().format('YYYYMMDD_HHmmss')}.csv`);
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            window.URL.revokeObjectURL(url); // Clean up
          })
          .catch(error => {
            console.error('Error downloading file:', error);
            this.$message({
              message: 'Download failed. Please try again.',
              type: 'error'
            });
          });

      } catch (error) {
        console.error('Error during export:', error);
        this.$message({
          message: 'Export failed. Please try again.',
          type: 'error'
        });
      } finally {
        // It's hard to know when download finishes with window.location.href
        // Consider using a timeout or a more sophisticated download handling if needed
        setTimeout(() => {
            this.downloadLoading = false;
        }, 1500); // Stop loading indicator after a delay
      }
    },
    formateData(dataToFormat) {
      const formatedData = dataToFormat.map(record => (
        {
          adminssion_number: record.adminssion_number,
          roll_no: record.roll_no,
          name: record.name,
          parent_name: record.parents ? record.parents.name : '',
          phone: record.parents ? record.parents.phone : '',
          class: record.stdclasses ? record.stdclasses.name : '',
          gender: record.gender,
          fee: record.monthly_fee,
          dob: this.dateformat(record.dob), // Ensure dob is formatted
          b_form: record.b_form,
          status: record.status,
        }
      )
      );
      return formatedData;
    },
    formatJson(filterVal, jsonData) {
      return jsonData.map(v => filterVal.map(j => {
        if (j === 'timestamp') {
          return parseTime(v[j]);
        } else {
          return v[j];
        }
      }));
    },
    showFeeDetails(id) {
      this.studentid = id;
      this.openfeedetail = true;
    },
    generateStudentQRCode(id) {
      console.log(id);
      if (id) {
        this.studentid = id;
        this.showIDCard = true;
      } else {
        this.$message.error('Could not open ID card: Missing student data');
      }
    },
    closeIdcard() {
      this.showIDCard = false;
      this.studentid = null;
    },
    handleDelete(id) {
      this.$confirm('Are you sure you want to delete this student?', 'Warning', {
        confirmButtonText: 'OK',
        cancelButtonText: 'Cancel',
        type: 'warning'
      }).then(() => {
        // Add delete API call here
        student.destroy(id).then(() => {
          this.$message({
            type: 'success',
            message: 'Student deleted successfully!'
          });
          this.getList();
        }).catch(error => {
          this.$message.error('Failed to delete student');
        });
      }).catch(() => {
        this.$message({
          type: 'info',
          message: 'Delete cancelled'
        });
      });
    },
    async handlePromote() {
      if (!this.promoteForm.targetSession) {
        this.$message.warning('Please select a target session.');
        return;
      }

      const payload = {
        student_ids: this.multiStudentOption.multiStudent,
        target_session: this.promoteForm.targetSession,
      };

      // Parse tree-select value: 'class_5' or 'section_3'
      const sel = this.promoteForm.targetClassOrSection;
      if (sel) {
        if (String(sel).startsWith('section_')) {
          payload.target_section_id = parseInt(sel.split('_')[1]);
        } else if (String(sel).startsWith('class_')) {
          payload.target_class_id = parseInt(sel.split('_')[1]);
        }
      }

      this.promoteLoading = true;
      try {
        const { data } = await promoteStudents(payload);
        this.$message.success(data.message || `${this.multiStudentOption.multiStudent.length} student(s) promoted successfully.`);
        this.promoteDialogVisible = false;
        this.promoteForm = { targetSession: null, targetClassOrSection: null };
        this.getList();
      } catch (err) {
        this.$message.error('Promotion failed. Please try again.');
      } finally {
        this.promoteLoading = false;
      }
    },

    addClass() {

    },
    addSession() {

    },
    search_data() {

    }
  },
};
</script>
<style scoped>
/* DOB column header filter: a small rounded box with left/right borders
   holding the date range picker (it has its own clear icon). */
.dob-filter {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 4px;
}

.dob-filter-label {
  line-height: 1;
}

.dob-filter-box {
  display: inline-flex;
  align-items: center;
  padding: 2px 5px;
  border-left: 1px solid var(--el-border-color);
  border-right: 1px solid var(--el-border-color);
  border-radius: 8px;
  background: var(--el-fill-color-lighter);
}

.dob-filter-box :deep(.el-range-editor.el-input__wrapper) {
  padding: 0 4px;
  background: transparent;
  box-shadow: none;
}

.dob-filter-box :deep(.el-date-editor--daterange) {
  width: 140px;
}

/* The calendar prefix eats row-width in the narrow header cell */
.dob-filter-box :deep(.el-range__icon) {
  display: none;
}

.dob-filter-box :deep(.el-range-input) {
  font-size: 11px;
}

.dob-date-picker {
  font-size: 11px;
}

/* Success Alert */
.success-alert {
  margin-bottom: 16px;
  border-radius: 6px;
}

/* Section text in class column */
.section-text {
  font-size: 10px;
  color: #909399;
}

</style>

<style scoped>
.editable-cell {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  cursor: text;
  padding: 2px 6px;
  margin-left: -6px;
  border-radius: 4px;
  border: 1px dashed transparent;
  white-space: nowrap;
  font-variant-numeric: tabular-nums;
  transition: background .15s, border-color .15s;
}

.editable-cell .pen {
  opacity: 0;
  color: var(--el-color-primary);
  font-size: 12px;
  transition: opacity .15s;
}

.editable-cell:hover {
  background: var(--el-fill-color-light);
  border-color: var(--el-border-color);
}

.editable-cell:hover .pen {
  opacity: 1;
}

.name-cell {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  color: var(--el-text-color-primary);
  font-weight: 500;
}

.name-cell:hover {
  color: var(--el-color-primary);
}
</style>

<style>
/* Row actions menu (teleported, so not scoped) */
.student-actions-menu {
  min-width: 240px;
}

.student-actions-menu .act-group {
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: .06em;
  color: var(--el-text-color-secondary);
  padding: 8px 16px 4px;
  font-weight: 600;
}

.student-actions-menu .i-green .el-icon { color: var(--c-green); }
.student-actions-menu .i-blue .el-icon { color: var(--c-blue); }
.student-actions-menu .i-violet .el-icon { color: var(--c-violet); }
.student-actions-menu .i-sky .el-icon { color: var(--c-sky); }
.student-actions-menu .i-amber .el-icon { color: var(--c-amber); }
.student-actions-menu .i-orange .el-icon { color: var(--c-orange); }
.student-actions-menu .i-teal .el-icon { color: var(--c-teal); }
.student-actions-menu .danger,
.student-actions-menu .danger .el-icon { color: var(--c-rose); }
.student-actions-menu .danger:hover {
  background: color-mix(in srgb, var(--c-rose) 10%, transparent) !important;
  color: var(--c-rose) !important;
}
</style>
