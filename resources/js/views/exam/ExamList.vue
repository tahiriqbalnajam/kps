<template>
  <div class="app-container">
    <FilterBar>
      <el-input
        v-model="query.filter.title"
        placeholder="Search exams"
        class="fb-search"
        prefix-icon="Search"
        clearable
        @input="handleSearch"
      />
      <el-tree-select
        v-model="query.filter.class_id"
        :data="classes"
        placeholder="All classes"
        clearable
        check-strictly
        @change="handleSearch"
      />
      <el-date-picker
        v-model="query.filter.created_at"
        type="date"
        placeholder="Any date"
        format="DD MMM, YYYY"
        value-format="YYYY-MM-DD"
        clearable
        @change="handleSearch"
      />
      <template #actions>
        <el-button icon="Download" :loading="downloadLoading" @click="handleDownload">Export</el-button>
        <el-button type="primary" icon="Plus" @click="addExamFunc()">Add exam</el-button>
      </template>
    </FilterBar>
    <el-card shadow="never" class="table-card">
      <testing />
      <el-table :data="examdata" height="600" style="width: 100%">
        <el-table-column prop="title" label="Exam"  />
        <el-table-column prop="classes.name" label="Class"  />
        <el-table-column label="Section" width="120">
          <template #default="scope">
            {{ scope.row.section?.name || 'All' }}
          </template>
        </el-table-column>
        <el-table-column prop="created_at" label="Date">
          <template #default="scope">
            {{changeDate(scope.row.created_at)}}
          </template>
        </el-table-column>
        <el-table-column label="Actions" width="100" align="center">
          <template #default="scope">
            <el-dropdown trigger="click" @command="handleCommand($event, scope.row)">
              <el-button type="primary" size="small">
                Actions <el-icon class="el-icon--right"><arrow-down /></el-icon>
              </el-button>
              <template #dropdown>
                <el-dropdown-menu>
                  <el-dropdown-item command="edit">
                    <el-icon><Edit /></el-icon> Edit Subjects
                  </el-dropdown-item>
                  <el-dropdown-item command="add-marks">
                    <el-icon><DocumentAdd /></el-icon> Add Marks
                  </el-dropdown-item>
                  <el-dropdown-item command="datesheet">
                    <el-icon><Calendar /></el-icon> View Datesheet
                  </el-dropdown-item>
                  <el-dropdown-item command="view-marks">
                    <el-icon><List /></el-icon> View Marks
                  </el-dropdown-item>
                  <el-dropdown-item command="print-reports">
                    <el-icon><GoldMedal /></el-icon> Print Reports
                  </el-dropdown-item>
                  <el-dropdown-item command="award-list" divided>
                    <el-icon><Document /></el-icon> Award List
                  </el-dropdown-item>
                  <el-dropdown-item command="delete" divided style="color: #f56c6c;">
                    <el-icon><Delete /></el-icon> Delete
                  </el-dropdown-item>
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
        :page-sizes="[10, 15, 20, 30, 50, 100]"
        :disabled="disabled"
        background
        layout="total, sizes, prev, pager, next, jumper"
        :total="total"
        @size-change="handleSizeChange"
        @current-change="handleCurrentChange"
      />
    </el-card>
    <add-exam 
      v-if="addExamVisible" 
      :addExamVisible="addExamVisible" 
      :examToEdit="examToEdit"
      @examAdded="handleExamAdded" 
      @examUpdated="handleExamUpdated"
      @update:visible="addExamVisible = $event" 
    />
    <add-marks v-if="addMarksVisible" :addMarksVisible="addMarksVisible" :exam="selectedExam" :class_id="selectedExam.class_id" @close="addMarksVisible = false" />
    <view-marks-list v-if="viewMarksListVisible" :viewMarksListVisible="viewMarksListVisible" :exam="selectedExam" @close="viewMarksListVisible = false" />
    <print-reports v-if="printReportsVisible" :printReportsVisible="printReportsVisible" :exam="selectedExam" @close="printReportsVisible = false" />
    <award-list-print
      v-if="awardListVisible"
      v-model="awardListVisible"
      :examData="awardListData.exam"
      :students="awardListData.students"
      :totalPossibleMarks="awardListData.totalPossibleMarks"
      @close="awardListVisible = false"
    />
    <date-sheet-print
      v-if="datesheetVisible"
      v-model="datesheetVisible"
      :exam="datesheetData.exam"
      :school="datesheetData.school"
    />
  </div>
</template>
<script>
import { Edit, Plus, Download, DocumentAdd, List, GoldMedal, ArrowDown, Document, Delete, Calendar, Search } from '@element-plus/icons-vue';
import { debounce } from 'lodash';  // Add this import
import Pagination from '@/components/Pagination/index.vue';
import Resource from '@/api/resource';
import AddExam from './components/AddExam.vue';
import AddMarks from './components/AddMarks.vue';
import ViewMarksList from './components/ViewMarksList.vue';
import PrintReports from './components/PrintReports.vue';
import AwardListPrint from './components/AwardListPrint.vue';
import DateSheetPrint from './components/DateSheetPrint.vue';
import moment from 'moment';
import { transformClassesToTree } from '@/utils/classHelper';
import { sessionStore } from '@/store/session';
const examRes = new Resource('exams');
const classRes = new Resource('classes');

export default {
    name: 'ExamList',
    components: {
        Pagination,
        AddExam,
        AddMarks,
        ViewMarksList,
        PrintReports,
        AwardListPrint,
        DateSheetPrint,
    },
    data() {
        return {
          Loading: false,
          total: 0,
          examdata: [],
          addExamVisible: false,
          addMarksVisible: false,
          viewMarksListVisible: false,
          printReportsVisible: false,
          awardListVisible: false,
          datesheetVisible: false,
          datesheetData: {
            exam: {},
            school: {},
          },
          awardListData: {
            exam: {},
            students: [],
            totalPossibleMarks: 0,
          },
          selectedExam: null,
          examToEdit: null,
          classes: [],
          query: {
            page: 1,
            limit: 15,
            filter: {
              title: '',
              class_id: '',
              created_at: '',
            },
          },
        };
    },
    computed: {
      currentSessionId() {
        return sessionStore().currentSessionId;
      },
    },
    created() {
      this.get_Exams();
      this.getClasses();
    },
    watch: {
      currentSessionId() {
        this.get_Exams();
      },
    },
    methods: {
      changeDate(date) {
        return moment(date).format('DD/MM/YYYY');
      },
      async handleSizeChange (val) {
        this.query.limit = val
        await this.get_Exams()
      },
      async handleCurrentChange (val) {
        this.query.page = val
        await this.get_Exams()
      },
      async get_Exams() {
        this.Loading = true;
        if (this.currentSessionId) this.query.filter.session_id = this.currentSessionId;
        const { data } = await examRes.list(this.query);
        this.Loading = false;
        this.examdata = data.exams.data;
        this.total = data.exams.total;

      },
      async getClasses() {
        const { data } = await classRes.list({ include: 'sections' });
        this.classes = transformClassesToTree(data.classes.data);
      },
      handleSearch: debounce(function() {
        this.query.page = 1; // Reset to first page when searching
        this.get_Exams();
      }, 300),
      addExamFunc() {
        this.examToEdit = null;
        this.addExamVisible = true;
      },
      editExam(exam) {
        this.examToEdit = exam;
        this.addExamVisible = true;
      },
      handleExamAdded() {
        this.get_Exams();
        this.addExamVisible = false;
      },
      handleExamUpdated() {
        this.get_Exams();
        this.addExamVisible = false;
        this.examToEdit = null;
      },
      openAddMarks(exam) {
        this.selectedExam = exam;
        this.addMarksVisible = true;
      },
      openViewMarksList(exam) {
        this.selectedExam = exam;
        this.viewMarksListVisible = true;
      },
      openPrintReports(exam) {
        this.selectedExam = exam;
        this.printReportsVisible = true;
      },
      handleCommand(command, exam) {
        switch(command) {
          case 'edit':
            this.editExam(exam);
            break;
          case 'add-marks':
            this.openAddMarks(exam);
            break;
          case 'view-marks':
            this.openViewMarksList(exam);
            break;
          case 'print-reports':
            this.openPrintReports(exam);
            break;
          case 'award-list':
            this.downloadAwardList(exam);
            break;
          case 'datesheet':
            this.openDateSheet(exam);
            break;
          case 'delete':
            this.deleteExam(exam);
            break;
        }
      },
      async openDateSheet(exam) {
        try {
          const url = new URL(`/api/exams/${exam.id}/datesheet`, window.location.origin);
          const response = await fetch(url.toString(), {
            method: 'GET',
            headers: {
              'Authorization': `Bearer ${localStorage.getItem('token')}`,
              'Accept': 'application/json',
              'Content-Type': 'application/json',
            },
          });

          if (!response.ok) {
            throw new Error('Failed to load date sheet');
          }

          const result = await response.json();
          this.datesheetData = {
            exam: result.data.exam,
            school: result.data.school,
          };
          this.datesheetVisible = true;
        } catch (error) {
          console.error('Error loading date sheet:', error);
          this.$message.error('Failed to load date sheet');
        }
      },
      async deleteExam(exam) {
        try {
          await this.$confirm(`Delete exam "${exam.title}"? This cannot be undone.`, 'Confirm Delete', {
            confirmButtonText: 'Delete',
            cancelButtonText: 'Cancel',
            type: 'warning',
            confirmButtonClass: 'el-button--danger',
          });
          await examRes.destroy(exam.id);
          this.$message.success('Exam deleted successfully');
          this.get_Exams();
        } catch (e) {
          if (e !== 'cancel') {
            const msg = e.response?.data?.message || 'Failed to delete exam';
            this.$message.error(msg);
          }
        }
      },
      async downloadAwardList(exam) {
        try {
          this.$message.info('Loading award list...');

          const url = new URL(`/api/exams/${exam.id}/award-list`, window.location.origin);
          if (this.currentSessionId) url.searchParams.set('session_id', this.currentSessionId);

          const response = await fetch(url.toString(), {
            method: 'GET',
            headers: {
              'Authorization': `Bearer ${localStorage.getItem('token')}`,
              'Accept': 'application/json',
              'Content-Type': 'application/json',
            },
          });
          
          if (!response.ok) {
            throw new Error('Failed to load award list');
          }
          
          const result = await response.json();
          
          this.awardListData = {
            exam: result.data.exam,
            students: result.data.students,
            totalPossibleMarks: result.data.totalPossibleMarks,
          };
          
          this.awardListVisible = true;
          
        } catch (error) {
          console.error('Error loading award list:', error);
          this.$message.error('Failed to load award list');
        }
      },
    },
    mounted() {
        // Code to run when the component is mounted goes here
    },
};
</script>


