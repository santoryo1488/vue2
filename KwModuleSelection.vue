<template>
    <div class="kw-content-select-new">
      <div class="kw-header-select">
          <div class="col-3" style="display: flex; align-items: center;padding-left: 2%;">
            <div v-if="alogos.length > 0" style="padding-left: 0.5%;padding-right: 0.5%;display: flex; flex-direction: row;" class="" >
              <div v-for="(logo, index) in alogos" :key="index" style="padding-left: 0.5%; padding-right: 0.5%;">
                <a :href="logo.href ? logo.href : '#'" target="_blank">
                  <img 
                    :src="logo.img ? logo.img : 'data:,'" 
                    :width="logo.width ? logo.width : '100%'" 
                    :height="logo.height ? logo.height : '100%'" 
                    alt=""
                  >
                </a>
              </div>
            </div>
          </div>
          <div class="col-6 kw-main-entry-header-text-new-container">
            <!-- <div class="col-6 kw-main-entry-header-text" style="display: flex;justify-content: center;align-items: center;"> -->
            <div>
              <div class="kw-main-entry-header-text-new" style="display: flex;justify-content: center;align-items: center;">
                <p class="kw-main-entry-text" style="margin:0"> {{ titleSys }}</p>
              </div>	
            </div>
            <div style="display:flex; justify-content: center;align-items: center; padding-top: 10px;">
              <b>{{ subTitleSys }}</b>
            </div>
          </div>
          <div class="col-3" style="align-items: center;display: flex;justify-content: space-between; padding: 0">
              <div v-if="visibleShowTime" class="kw-clock-container">
                  <kw-clock class="kw-main-entry-text"
                    :visible="true"
                  />
              </div>
              <div style="display:flex; flex-direction:column; align-items: inherit;">
                <dx-drop-down-button
                    class="kw-dropbtn-user-select"
                    icon="user"
                    :text="nameUser"
                    :split-button="true"
                    type="normal"
                    styling-mode="text"
                    :items="userMenu"
                    display-expr="name"
                    key-expr="id"
                    :focus-state-enabled="false"
                    :dropDownOptions="getDropDownOptions()"
                    @button-click="showUserInfo"
                    @item-click="onClickAvatarMenu">
                </dx-drop-down-button>
                <div v-if="isRoleMode" class="kw-role-container">
                  <span class="kw-role">{{ roleName }}</span>
                </div>
              </div>
          </div>	
      </div>
      <div class="kw-modules-container">
        <dx-scroll-view
          id="scrollview"
          ref="scrollViewWidget"
          class="kw-mod-sel-scroll"
          show-scrollbar="onHover"
        >
          <div :style="contentStyle">
            <template v-if="isDescriptionLoaded || authorizedData.appId">
              <div class="kw-modules-content">
                <div v-if="isRoleMode && !userRole" class="kw-content-list" >
                  <div class="kw-roles">
                      <div class="kw-header">
                        <h5>{{ rolesTitle }}</h5>
                      </div>
                      <kw-roles
                        :data-source="rolesList"
                        @chose-role="onSetRole">
                      </kw-roles>
                  </div>
                </div>   
                <div class="kw-content-list" :style="getContentListStyles" v-else-if="!authorizedData.appId">
                  <div v-if="availableApps.length" style="width:50%" v-show="items.visible" v-for="items in compItemsTile">
                    <div class="kw-list">
                        <h5 style="margin:auto">{{ items.modules }}</h5>
                        <div class="kw-content-col">
                          <div @click="itemClickTile($event, item)" v-show="item.visible" v-for="item in items.items" 
                              class="kw-content-col-item">
                            <div>
                              <div class="kw-img-container">
                                <svg :width="Number(item.image.width.slice(0, -2))/2"
                                    :height="Number(item.image.height.slice(0, -2))/2">
                                  <use :xlink:href="item.image.src"></use>
                                </svg>
                              </div>
                            </div>
                            <!-- {{ item.text }} -->
                            <div class="kw-content-col-item-text">
                              <div style="font-size: 16px !important;">
                                <b>{{ item.text }}</b>
                              </div>                    
                              <span>
                                <!-- {{ item.addText }} -->
                                <div v-html="item.addText"></div>
                              </span>
                            </div>
                          </div>
                        </div>
                    </div>
                  </div>
                <div v-else style="width:100%;height:100%">
                  <span class="kw-empty">Нет доступных приложений. Обрабитесь к администратору!</span>
                </div>
              </div>
            </div>
          </template>
        </div>
      </dx-scroll-view>
    </div>
    <dx-load-panel :position="positionLoad" :visible.sync="loadVisPanel" :show-pane="true" message="Загрузка данных"
      shading-color="rgba(0,0,0,0.4)" />
    <kw-msg-dialog v-if="errorMsg" :message="errorMsg" :type="typeMessage" @closedialog="errorMsg = null" />
    <kw-user-info v-if="popupInfo" container="div.kw-dropbtn-user-select" @close="popupInfo = false">
    </kw-user-info>
    <!-- смена пароль -->
    <kw-password-restore-popup v-if="showPasswordChange" :var-pass-res="'change-password'" title="Смена пароля"
      @close="showPasswordChange = false">
    </kw-password-restore-popup>
    <kw-info-app v-if="showInfoApp" @close="showInfoApp = false" />
  </div>
</template>

<script>
import { DxDropDownButton, DxLoadPanel, DxScrollView } from 'devextreme-vue'
// import DxTileView from 'devextreme-vue/tile-view'
import DxButton from 'devextreme-vue/button'
import auth from '../dashboard.js'
// import { mapState } from "vuex"

import KwMsgDialog from './library/mics/KwMsgDialog.vue'
import KwUserInfo from './authentication/KwUserInfo.vue'
//смена пароля
import KwPasswordRestorePopup from './authentication/KwPasswordRestorePopup.vue'
// часы
import KwClock from "./library/mics/KwClock.vue"
import KwRoles from "./authentication/KwRoles.vue"
import KwInfoApp from './KwInfoApp.vue'

export default {
  components: {
    // DxTileView,
    DxDropDownButton,
    DxLoadPanel,
    DxScrollView,
    DxButton,

    KwMsgDialog,
    KwUserInfo,
    KwPasswordRestorePopup,
    KwClock,
    KwInfoApp,
    KwRoles
  },
  props: {
    appData: {
      type: Object,
      default: null
    },
    logos: {
      type: Array,
      default: () => []
    },
    objAuthorized: {
      type: Object
    },
    showTime: {
      type: Boolean
    },
    titles: {
      type: Array
    },
    isChangingRole: {
      type: Boolean,
      default: false
    }
  },
  data() {
    return {
      authorized: false,
      userData: {},
      userProfile: null,
      isNewApplication: true,
      isNewRole: false,
      showRolesList: false,
      userRole: null,
      authorizedData: null,
      lastHiddenTime: null,
      lastVisibleTime: null,
      loadVisPanel: false,
      positionLoad: { of: 'window' },
      errorMsg: null,
      typeMessage: 'error',
      showPasswordChange: false,
      tileViewAttributes: {
        id: 'elementId',
        class: 'kw-tile-select'
      },
      userProfile: null,
      availableApps: [],
      windowWidth: window.innerWidth,
      itemsAvatar: [
        { id: 1, icon: "user", name: "Пользователь" },
        { id: 2, icon: "fas fa-users", name: "Сменить роль", visible: false },
        { id: 3, icon: "key", name: "Сменить пароль", visible: true },
        { id: 5, icon: "info", name: "О приложении" },
        { id: 4, icon: "runner", name: "Выйти", visible: true }
      ],
      popupInfo: false,
      inactivitytimeuser: 0,
      noActiveDelay: 0,
      nowNoActive: 0,
      timerActive: 15,
      stopInterval: null,
      isDescriptionLoaded: false,
      changeRole: false,
      showInfoApp: false,
      itemsTile: [
        {
          id: 1,
          // modules: 'Пользовательские модули',
          modules: 'Учет и контроль',
          visible: false,
          items: [
            {
              id: 1,
              // text: 'Табличный',
              text: 'Управление данными',
              addText: '',
              name: 'KomdivWeb',
              visible: false,
              image: {
                src:'/css/sprite.svg#icon-object',
                height: '62px',
                width: '62px'
              },
            },
            {
              id: 2,
              text: 'Управление данными (плиточное представление)',
              addText: '',
              name: 'TileWeb',
              visible: false,
              image: {
                src:'/css/sprite.svg#icon-tile.',
                height: '62px',
                width: '62px'
              },
            },
            {
              id: 3,
              text: 'Информационно-поисковый интерфейс',
              addText: '',
              name: 'SearchWeb',
              visible: false,
              image: {
                src:'/css/sprite.svg#icon-tile',
                height: '62px',
                width: '62px'
              },
            },
            {
              id: 4,
              text: 'Вип панели',
              addText: '',
              name: 'VipPanelWeb',
              visible: false,
              image: {
                src:'/css/sprite.svg#icon-tile',
                height: '62px',
                width: '62px'
              },
            },
            {
              id: 5,
              text: 'Журнал отсутствия',
              addText: '',
              name: 'AbsLogWeb',
              visible: false,
              image: {
                src:'/css/sprite.svg#icon-tile',
                height: '62px',
                width: '62px'
              },
            },
            {
              id: 6,
              text: 'Журнал почтовых отправлений',
              addText: '',
              name: 'MailLogWeb',
              visible: false,
              image: {
                src:'/css/sprite.svg#icon-tile',
                height: '62px',
                width: '62px'
              },
            },
            {
              id: 7,
              text: 'Журнал документов',
              addText: '',
              name: 'DocLogWeb',
              visible: false,
              image: {
                src:'/css/sprite.svg#icon-tile',
                height: '62px',
                width: '62px'
              },
            }
          ]
        },
        {
          id: 2,
          modules: 'Администрирование',
          visible: false,
          items: [
            {
              id: 1,
              // text: 'Настройка <br> объектов учета',
              text: 'Настройка объектов учета ',
              addText: '',
              name: 'MngObjectWeb',
              visible: false,
              image: {
                src:'/css/sprite.svg#icon-mngObject',
                height: '62px',
                width: '62px'
              },
            },
            {
              id: 2,
              // text: 'Управление <br> правами пользователей',
              text: 'Управление правами пользователей ',
              addText: '',
              name: 'MngAccessWeb',
              visible: false,
              image: {
                src:'/css/sprite.svg#icon-mngAccess',
                height: '62px',
                width: '62px'
              },
            },
            {
              id: 3,
              // text: 'Ведение <br> системных настроек',
              text: 'Ведение системных настроек ',
              addText: '',
              name: 'MngSettingsWeb',
              visible: false,
              image: {
                src:'/css/sprite.svg#icon-mngSettings',
                height: '62px',
                width: '62px'
              },
            },
            {
              id: 4,
              // text: 'Ведение <br> системных настроек',
              text: 'Аудит безопасности ',
              addText: '',
              name: 'MngLogsWeb',
              visible: false,
              image: {
                src:'/css/sprite.svg#icon-mngLogs',
                height: '62px',
                width: '62px'
              },
            },
            {
              id: 5,
              text: 'Управление уведомлениями пользователей',
              addText: '',
              name: 'MngMessageWeb',
              visible: false,
              image: {
                src:'/css/sprite.svg#icon-mngMessage',
                height: '62px',
                width: '62px'
              },
            },
          ]
        },
      ],

    }
  },
  computed: {
    rolesTitle() {
      return this.isChangingRole ? "Выберите роль" : "Для начала работы выберите роль"
    },
    roleName() {
      return this.userRole ? "(" + this.userRole.role_name + ")" : null
    },
    userMenu() {
      // console.log(!this.authorizedData?.roleMode,this.rolesList?.length,this.isChangingRole)
      return !this.authorizedData?.roleMode || this.rolesList?.length == 1 || (!this.userRole && this.isChangingRole) ? 
                      this.itemsAvatar.filter( item => item.name != "Сменить роль" && item.name != "Сменить пароль") : 
                      this.itemsAvatar 
    },
    visibleShowTime() {
      return this.appData ? this.appData.showTime : this.showTime
    },
    alogos() {
      const test = this.appData ? this.appData.welcomelogos : this.logos
      // console.log(test)
      return this.appData ? this.appData.welcomelogos : this.logos
    },
    titleSys() {
      return this.windowWidth <= 900 ? (this.appData ? this.appData.shorttitle : this.titles[2]) : (this.appData ? this.appData.title : this.titles[1])
    },
    subTitleSys() {
      return this.windowWidth <= 900 ? 'СУД' : 'СИСТЕМА УПРАВЛЕНИЯ ДАННЫМИ'
    },
    contentStyle() {
      return this.windowWidth <= 900 ? 'display: flex; justify-content: space-evenly; flex-direction: column; align-items: center;' :
        'display: flex; justify-content: space-evenly;'
    },
    compItemsTile() {
      // Скрытие модуля
      this.itemsTile.forEach(element => {
        element.items.forEach(item => {
          item.visible = false
          // console.log("AVAILABLEAPPS::",this.availableApps) 
          if (this.availableApps) {
            item.visible = this.availableApps.includes(item.name)
          }
        })
        // Скрытие наименование
        element.visible = !!element.items.find( el => el.visible == true)
      })
      // console.log("this.itemsTile::::",this.itemsTile)
      return this.itemsTile
    },
    getContentListStyles() {
      const visibleItems = this.compItemsTile.filter(item => item.visible);
      return {
        display: 'flex',
        justifyContent: visibleItems.length === 1 ? 'center' : 'unset'
      };
    },
    nameUser() {
      if (this.windowWidth <= 1270) {
        return ''
      } else {
        return this.userProfile?.fio ?? "Неопределенная УЗ"
      }
    },
    rolesList() {
      return this.authorizedData?.rolesList
    },
    // isOneRole() {
    //   return  this.rolesList?.length == 1 
    // },
    isRoleMode() {
      return this.authorizedData?.roleMode
    }
  },
  methods: {
    safeUpdateAuthorizedData(data) {
    if (!data) return;
    this.authorized = true;
    this.userData = { ...(this.userData || {}), ...(data || {}) };
    },

    safeUpdateUserData(userData) {
      if (!userData) return;
      this.userData = { ...(this.userData || {}), ...(userData || {}) };
    },

    onSetRole(role) {
      // устанавливаем роль
      this.userRole = role
      const changeRoleItem = this.itemsAvatar.find(item => item.id === 2);
      if (changeRoleItem) {
        // Изменим значение visible на true
        changeRoleItem.visible = true;
      }
      // console.log("onSetRole",this.userRole.roles_apps, this.authorizedData)
      // актуализируем признак изменения роли
      this.isNewRole = sessionStorage.getItem('role') !== this.userRole.role_name
      if (this.isNewRole) { //выбрана новая роль
        // сохраняем наименование роли для визуализации на странице
        sessionStorage.setItem('role',this.userRole.role_name)
        // сохраняем идентификатор приложения для операции "Смена роли"
        sessionStorage.setItem('appId',this.authorizedData.appId)
        // список доступных приложений для роли 
        this.availableApps = this.userRole.roles_apps
        // обновляем список доступных приложений
        sessionStorage.setItem('availableApps',JSON.stringify(this.availableApps))
      } else {

      } 
      // console.log("USERROLE::::",role,"APPID:::",this.authorizedData.appId,"ISNEWROLE:::",this.isNewRole,"ISNEWAPP",this.isNewApplication)
      if (this.authorizedData.appId) { // роли назначено приложение
        // загружаем приложение
        // console.log("authorizedData::",this.authorizedData, ",APPS:::",this.availableApps)
        auth.signinapp(this, {user: this.userProfile.uid, appName: this.availableApps[0], role: this.userRole})
        // auth.signinapp(this, {user: this.userProfile.uid, appName: this.authorizedData.availableApp , role: this.userRole})
      } else {
        
        
        if (this.userRole.roles_apps.length == 1) { // у роли есть доступ только к одну приложению
          // заглушка - фиктивный идентификатор - для пропуска отрисовки списка приложений
          this.authorizedData.appId = 888
          // актуализируем признак смены приложения
          this.isNewApplication = sessionStorage.getItem('appName') !== this.userRole.roles_apps[0]
          if (this.isNewApplication) { //приложение изменилось
            // сохраняем наименование приложения в сессии
            sessionStorage.setItem('appName',this.userRole.roles_apps[0])
          }
          // загружаем приложение
          auth.signinapp(this, {user: this.userProfile.uid, appName: this.userRole.roles_apps[0], role: this.userRole})
        } else {
          if (this.isNewRole) {
            // список доступных приложений для роли 
            this.availableApps = this.userRole.roles_apps
            // обновляем список доступных приложений
            sessionStorage.setItem('availableApps',JSON.stringify(this.availableApps))
          }
        }
      }
      
    },
    onClickAvatarMenu(item) {
      switch (item.itemData.name) {
        case "Пользователь":
          this.showUserInfo()
          break
        case "Сменить пароль":
          this.showPasswordChange = true
          break
        case "Сменить роль":
          this.userRole = null
          this.showRolesList = true
          break
        case "О приложении":
          this.showInfoApp = true
          break
        case "Выйти":
          this.loadVisPanel = true
          auth.signout(this, false, this.isChangingRole)
          this.$emit("quit")
          break
      }
    },
    getDropDownOptions() {
      // Проверяем длину nameUser
      if ((this.nameUser || '').length <= 11)
      if (this.nameUser.length <= 11) {
          // Возвращаем опции для короткого nameUser
          return { width: 160 };
      } else {
          // Возвращаем пустой объект, если nameUser длиннее 11 символов
          return {};
      }
    },
    showUserInfo() {
      this.popupInfo = true;
    },
    itemClickTile(e, item) {
      this.loadVisPanel = true;

      const selectedApp = item?.name;                     // какое приложение кликнули
      const prevApp     = sessionStorage.getItem('appName') || '';
      const isNewApp    = prevApp !== selectedApp;

      // держим реактивное свойство как раньше
      this.isNewApplication = isNewApp;

      // если выбрано другое приложение — запомним его и список доступных
      if (isNewApp) {
        sessionStorage.setItem('appName', selectedApp);
        sessionStorage.setItem('availableApps', JSON.stringify(this.availableApps));
      }

      // нужно ли реально вызывать авторизацию:
      // - если НЕ меняем роль → всегда да
      // - если меняем роль → да, только когда роль новая ИЛИ приложение сменилось
      const shouldSignIn = !this.isChangingRole || this.isNewRole || isNewApp;

      if (!shouldSignIn) {
        // режим смены роли, но ничего не изменилось — просто сообщаем об окончании
        this.$emit('role-changed');
        return;
      }

      // базовый payload
      const payload = {
        user: this.userProfile.uid,
        appName: selectedApp,
      };

      // передаём роль, когда она нужна
      if (this.isChangingRole || this.isRoleMode) {
        payload.role = this.userRole;
      }

      auth.signinapp(this, payload);
    },
    startActiveUser() {
        setInterval(() => this.nowNoActive++, 1000);
        this.stopInterval = setInterval(() => this.updateChat(), 1000);
        document.onmousemove = this.activeUser; // Ставим обработчик на движение курсора мыши
    },
    activeUser() {
			this.nowNoActive = 0; // Обнуляем счётчик простоя секунд
      this.timerActive = 15;
    },
    updateChat() {
      if (this.nowNoActive >= this.noActiveDelay - 15) {
        this.timerActive = this.timerActive - 1
        if (this.timerActive !== 0 && this.timerActive >= 0) {
          this.typeMessage = 'warning'
          this.errorMsg = 'Ваш сеанс завершиться через ' + this.timerActive + ' секунд! Проведите мышкой по рабочему столу браузера!'
        }
			}
			if (this.nowNoActive >= this.noActiveDelay) { // Проверяем не превышен ли "предел активности" пользователя
        clearInterval(this.stopInterval);
        auth.signout(this, false, false)
        this.$emit("quit")
      }
    },
    handleVisibilityChange() {
      if (document.visibilityState === 'hidden') {
        // Записываем время, когда вкладка стала невидимой, в секундах
        this.lastHiddenTime = Math.floor(Date.now() / 1000);
      } else if (document.visibilityState === 'visible') {
        // Записываем время, когда вкладка стала видимой, в секундах
        this.lastVisibleTime = Math.floor(Date.now() / 1000);
        // Выполняем действие если вкладка была неактивной достаточно долго
        if (this.inactivitytimeuser !== 0) {
          if (this.lastHiddenTime && this.lastVisibleTime - this.lastHiddenTime > this.inactivitytimeuser * 60) {
            auth.signout(this, this.idLogUser);
          }
        }
      }
    },
    startOperation() {
      this.errorMsg = null
    },
    endOperation ({error, data = null, method}) {
      // console.log('endOperation error',error)
      // console.log('endOperation data',data)
      this.isLoading = false
      if (!error) {
        const KomdivWeb = data.KomdivWeb ? data.KomdivWeb.description : null;
        const MngAccessWeb = data.MngAccessWeb ? data.MngAccessWeb.description : null;
        const MngLogsWeb = data.MngLogsWeb ? data.MngLogsWeb.description : null;
        const MngObjectWeb = data.MngObjectWeb ? data.MngObjectWeb.description : null;
        const MngSettingsWeb = data.MngSettingsWeb ? data.MngSettingsWeb.description : null;
        const TileWeb = data.TileWeb ? data.TileWeb.description : null;
        const SearchWeb = data.SearchWeb ? data.SearchWeb.description : null;
        const MngMessageWeb = data.MngMessageWeb ? data.MngMessageWeb.description : null;


        const item = this.itemsTile.find(item => item.id === 2); // Найдите объект по id
        if (item) {
          item.items.forEach(subItem => {
            if (subItem.id === 1) {
              subItem.addText = MngObjectWeb;
            } else if (subItem.id === 2) {
              subItem.addText = MngAccessWeb;
            } else if (subItem.id === 3) {
              subItem.addText = MngSettingsWeb;
            } else if (subItem.id === 4) {
              subItem.addText = MngLogsWeb;
            } else if (subItem.id === 5) {
              subItem.addText = MngMessageWeb;
            }
          });
        }

        const itemYpr = this.itemsTile.find(item => item.id === 1);
        if (itemYpr) {
          itemYpr.items.forEach(subItem => {
            switch (subItem.id) {
              case 1: subItem.addText = KomdivWeb
                break
              case 2: subItem.addText = TileWeb
                break
              case 3: subItem.addText = SearchWeb
                break
            }
          })
        }

        this.isDescriptionLoaded = true
      } else {
        this.errorMsg = error
      }
    },
  },

  watch: {
    objAuthorized: {
      handler(newVal) {
        if (newVal) {
          this.safeUpdateAuthorizedData(newVal);
        }
      },
      immediate: true,
      deep: true
    },

    appData: {
      handler(newVal) {
        if (newVal && newVal.initData) {
          this.safeUpdateAuthorizedData(newVal.initData);
        }
      },
      immediate: true,
      deep: true
    }
  },

  mounted() {
    window.onresize = (e) => {
      this.windowWidth = window.innerWidth
    }
    document.onmousemove = this.activeUser;
  },
  beforeDestroy() {
    document.removeEventListener('visibilitychange', this.handleVisibilityChange);
    if (this.stopInterval) {
      clearInterval(this.stopInterval);
      this.stopInterval = null;
      document.onmousemove = null;
    }
  },
  created() {
    const _settings = JSON.parse(localStorage.getItem('appsettings'))
    document.addEventListener('visibilitychange', this.handleVisibilityChange);
    if(sessionStorage.getItem('web_register') == 'integrated'){
      const visibleExit = this.itemsAvatar.find(item => item.id === 4)
      const visibleChangePass = this.itemsAvatar.find(item => item.id === 3)
      if(visibleExit && visibleChangePass) {
        visibleExit.visible = false
        visibleChangePass.visible = false
      }
    }
    if (_settings && _settings['inactivitytimeuser']) {
      this.inactivitytimeuser = parseInt(_settings['inactivitytimeuser'])
    }
    if(this.inactivitytimeuser !== 0){
      this.noActiveDelay = this.inactivitytimeuser * 60
      this.startActiveUser()
    }
    // <!-- console.log("MODULESELECTION APPDATA:::",this.appData) -->
    // console.log("this.objAuthorized",this.objAuthorized)
    // console.log('this.appData', this.appData, 'this.objAuthorized', this.objAuthorized)
    this.authorizedData = this.appData ? this.appData.initData : this.objAuthorized
    if (this.authorizedData.call == 'modulelist') {
      sessionStorage.setItem('rolesList', JSON.stringify(this.authorizedData.rolesList))
    }
    // список доступных приложений  
    // console.log("this.authorizedData:::",this.authorizedData)
    this.availableApps = this.authorizedData.availableApp

    // данные пользовательской УЗ
    this.userProfile = this.authorizedData.data
    
    if (localStorage.user) {
      let _account = JSON.parse(localStorage.getItem('user'));
      // признак физика или юрика
      _account["individual"] = _account["individual"] == 1 
      // сохраняем данные пользовательской УЗ в vuex 
      this.$store.commit('setUserStatus',_account)
    }
    if (this.rolesList?.length == 1) {
      this.userRole = this.rolesList[0]
    }
    // console.log('objAuthorized:::::',this.objAuthorized)
    if (!this.authorizedData.appId)
      auth.load_data(this, "/api/auth/loaddescription")
  }
}
</script>
<style scoped>
.kw-empty {
  font-size: 2rem;
  font-weight: bold;
}

.kw-header {
  width:60%;
  /* border-bottom: 1px #D9D9D9 solid; */
}

.kw-list {
  margin: auto;
  width: 80%;
}

.kw-main-entry-text {
    color: var(--start-color-font);
    color: #2C3756;
    font-size: 16px;
    font-weight: 700;
    margin-bottom: 0;
    text-align: center;
}

.kw-content-col {
  /* flex-grow: 1; */
  /* display: flex; */
  border-top: 2px solid #D9D9D9;
  padding-top: 10px;
  text-align: initial;
}

.kw-content-col-item {
  display: flex;
  padding: 20;
  /* flex-direction: column; */
  text-shadow: 0px 3px 5px rgba(175, 175, 175, 0.6);
}

.kw-content-col-item:hover {
  background-color: rgba(217, 217, 217, 0.15);
  cursor: pointer;
}

.kw-content-col-item:focus {
  background-color: rgba(217, 217, 217, 0.15);
}

.kw-content-col-item-text {
  display: flex;
  flex-direction: column;
  padding: 10px;
  overflow: auto;
}

.kw-modules-content {
  width: 80%;
  text-align: center;
  font-size: 0.9rem;
  display: flex;
}

.kw-content-list {
  flex: 1 1 50%;
  width: 100%;
}

.kw-roles {
  display: flex;
  flex-direction: column;
  align-items: center;
}

.kw-img-container {
  border-radius: 50%;
  background: var(--background-module-icon);
  display: flex;
  justify-content: center;
  align-items: center;
  width: 48px;
  height: 48px;
  box-shadow: 0px 3px 5px rgba(175, 175, 175, 0.6);
}

.kw-main-entry-header-text-new {
  color: #2C3756;
  font-size: 16px;
  /* font-weight: 700; */
  margin-bottom: 0;
  text-align: center;
}

.kw-main-entry-header-text-new-container {
  display: flex;
  flex-direction: column;
  justify-content: center;
}

.kw-content-select-new {
  width: 100%;
  height: 100%;
  /* background: #42424A; */
  background: #FFFFFF;
  border-radius: unset;

  /* font-family: 'PT Sans'; */
  color: #2C3756;
}

.kw-header-select {
  height: 10%;
  display: flex;
  box-shadow: 0px 5px 10px #D9D9D9;
  position: fixed;
  width: 100%;
  top: 0;
  left: 0;
}

.kw-modules-container {
  padding-top: 10%;
  height: 100%;
}
/* .kw-clock-container {
  margin-top: -1.4rem;
} */
/* .kw-role-container {
  margin: auto;
  font-size: 0.8rem;
}
.kw-role-container .kw-role {
  text-decoration: underline;
} */
/* .kw-type-text-select {
  font-style: normal;
  font-weight: bold;
  font-size: 36px;
  line-height: 48px;
  color: #F8F3F3;
  text-align: center;
}

.kw-tile-text-select{
  font-style: normal;
  font-weight: bold;
  font-size: 22px;
  line-height: 29px;
  text-align: center;
  color: #F2F2F2;
} */

.kw-mod-sel-scroll {
  height: 100%;
  padding-bottom: 5%;
}

/* .kw-tile-select .dx-scrollview-content.dx-tileview-wrapper {
  display: flex;
  align-items: center;
  justify-content: center;
}
.kw-tile-select .dx-item.dx-tile {
  background: #757373;
  box-shadow: 10px 7px 4px rgba(0, 0, 0, 0.25);
  border-radius: 25px;
  margin-left: 80px;
  margin-right: 80px;
  border: none;
  position: initial;
  cursor: pointer;
  transition: 1s;
  color: #dddddd
}
.kw-tile-select .dx-item.dx-tile.dx-state-hover {
  background: #c41a53;
  transform: scale(1.2);
} */
</style>

<style>

.kw-content-select-new .kw-dropbtn-user-select .dx-button-content .dx-icon {
  font-size: 18px !important;
  padding-top: 1px !important;
  /* color: var(--color-icon-0-level) !important; */
  color: #2C3756 !important;
}

.kw-content-select-new .kw-dropbtn-user-select .dx-button-content .dx-button-text {
  font-size: 16px !important;
  /* color: var(--start-color-font) !important; */
  color: #2C3756 !important;
  font-weight: bold !important;
}

.kw-content-select-new .dx-button-text {
  color: #2C3756 !important;
}

.kw-content-select-new .dx-list-item-content {
  color: #2C3756 !important;
}

.kw-content-select-new .dx-list-item-icon-container i {
  color: #2C3756 !important;
}

.kw-content-select-new .kw-content-col-item-text > div:hover {
  background-color: rgba(217, 217, 217, 0) !important;
}

.kw-content-select-new .kw-content-col-item-text>div:focus {
  background-color: rgba(217, 217, 217, 0) !important;
}
</style>
