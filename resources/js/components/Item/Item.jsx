import * as ElIcons from '@element-plus/icons-vue'
import ElSvgItem from './ElSvgItem.vue'

// Routes still name Bootstrap icons (meta.bootstrapIcon). The sidebar now shows
// Element Plus icons, so map each Bootstrap name to the closest Element Plus icon.
// Anything not listed falls back to the Bootstrap icon font.
const BI_TO_EP = {
  'house-fill': 'HomeFilled', 'speedometer2': 'Odometer', 'robot': 'MagicStick',
  'mortarboard-fill': 'School', 'person-lines-fill': 'User', 'people': 'User', 'people-fill': 'UserFilled',
  'person-vcard-fill': 'Postcard', 'person-gear': 'Avatar', 'person-circle': 'Avatar', 'person-workspace': 'Notebook',
  'currency-exchange': 'Money', 'currency-dollar': 'Money', 'credit-card-2-back-fill': 'CreditCard',
  'wallet2': 'Wallet', 'calculator': 'Coin', 'diamond-fill': 'CircleCheck', 'diamond-half': 'Clock',
  'calendar3-range': 'Calendar', 'calendar3': 'Calendar', 'calendar-plus': 'Calendar',
  'calendar-check-fill': 'Calendar', 'calendar-minus-fill': 'Calendar', 'calendar-date-fill': 'Calendar',
  'clipboard-minus-fill': 'Collection', 'book-half': 'Reading', 'book': 'Notebook',
  'journal-text': 'Document', 'journal-bookmark-fill': 'Notebook', 'clipboard2-pulse': 'EditPen',
  'clipboard2-data': 'DataAnalysis', 'graph-down-arrow': 'TrendCharts', 'graph-up': 'TrendCharts',
  'bar-chart-fill': 'Histogram', 'bar-chart-line-fill': 'Histogram', 'bar-chart-steps': 'Histogram',
  'pie-chart-fill': 'PieChart', 'trophy-fill': 'Trophy', 'camera-fill': 'Camera',
  'chat-right-text-fill': 'ChatDotRound', 'whatsapp': 'ChatLineRound', 'exclamation-triangle-fill': 'Warning',
  'megaphone-fill': 'Bell', 'clock-fill': 'Clock', 'watch': 'Timer', 'gear-fill': 'Setting',
  'file-earmark-spreadsheet-fill': 'Upload', 'file-spreadsheet': 'Tickets', 'file-earmark-text': 'Document',
  'file-earmark-bar-graph': 'DataLine', 'file-earmark-bar-graph-fill': 'DataLine',
  'list-check': 'List', 'list-ul': 'List', 'plus-circle': 'CirclePlus', 'dash-circle': 'Remove'
}

export default defineComponent({
  components: { ElSvgItem },
  props: {
    meta: {
      type: Object,
      default: null
    }
  },
  setup(props) {
    const renderItem = () => {
      const name = props.meta?.elSvgIcon || BI_TO_EP[props.meta?.bootstrapIcon]
      if (name && ElIcons[name]) {
        const Icon = ElIcons[name]
        return <el-icon class="menu-icon"><Icon /></el-icon>
      } else if (props.meta?.bootstrapIcon) {
        return <i class={`bi bi-${props.meta?.bootstrapIcon} menu-icon`}></i>
      }
    }
    return () => renderItem()
  }
})
