<?php
define('VOICES_HELPERS_CACHE_DIR', FILES_DIR . '/voices_helpers');
define('VOICES_HELPERS_CACHE', VOICES_HELPERS_CACHE_DIR . '/cache.html');
define('VOICES_HELPERS_LASTUPDATED', VOICES_HELPERS_CACHE_DIR . '/lastupdated.txt');

class VoicesHelpersPlugin extends Omeka_Plugin_AbstractPlugin
{
    const ELEMENT_SET_NAME = 'Voices Meta';
    
    protected $_hooks = array(
        'admin_head',
        'admin_footer',
        'config',
        'config_form',
        'initialize',
        'install',
        'uninstall',
        'uninstall_message',
    );
    
    protected $_filters = array(
        'admin_items_form_tabs',
        'admin_collections_form_tabs',
    );
    
    public function hookInitialize()
    {
    }
    
    public function hookUninstallMessage()
    {
        if(get_option('voices_delete_on_uninstall')){
            echo '<p>' . __(
            'Warning: Uninstalling will permanently delete the "%s" element set. To uninstall without deleting the element set and its data, stop and update plugin settings before uninstalling.', self::ELEMENT_SET_NAME) . '</p>';
        }
    }

    public function hookUninstall()
    {
        // Delete the element set.
        if(get_option('voices_delete_on_uninstall')){
            $this->_db->getTable('ElementSet')->findByName(self::ELEMENT_SET_NAME)->delete();
        }
        $this->_uninstallOptions();
        // Delete the project stats cache.
        foreach (array(VOICES_HELPERS_CACHE, VOICES_HELPERS_LASTUPDATED) as $file) {
            if (file_exists($file)) {
                unlink($file);
            }
        }
        if (is_dir(VOICES_HELPERS_CACHE_DIR)) {
            @rmdir(VOICES_HELPERS_CACHE_DIR);
        }
    }

    public function hookConfigForm()
    {
    ?>
        <h2><?php echo __('Settings'); ?></h2>
        <style>
            .helper{font-size:.85em;}
        </style>
        <fieldset id="settings">
            <div class="field">
                <div class="two columns alpha">
                    <label for="id_items"><?php echo __('Delete Data on Uninstall'); ?></label>
                </div>
                <div class="inputs five columns omega">
                    <?php echo get_view()->formCheckbox('voices_delete_on_uninstall', true,
            array('checked'=>(boolean)get_option('voices_delete_on_uninstall'))); ?>
                    <p class="explanation"><?php echo __('If checked, uninstalling the plugin will delete the %s element set and all data stored in related fields.', self::ELEMENT_SET_NAME); ?></p>
                </div>
            </div>
        </fieldset>	
    <?php
    }  

    public function hookAdminHead()
    {
        require dirname(__FILE__) . '/functions/functions.php';
    }

    public function hookAdminFooter()
    {
        require dirname(__FILE__) . '/functions/admin_footer.php';
    }

    public function filterAdminItemsFormTabs($tabs, $args)
    {
        unset($tabs[self::ELEMENT_SET_NAME]);
        return $tabs;
    }

    public function filterAdminCollectionsFormTabs($tabs, $args)
    {
        //var_dump(current_user()->role);
        if(current_user()->role !== 'super'){
            unset($tabs[self::ELEMENT_SET_NAME]);
        }
        return $tabs;
    }

    public function hookConfig()
    {
        set_option('voices_delete_on_uninstall', $_POST['voices_delete_on_uninstall']);
    }

    public function hookInstall()
    {
        $this->_installOptions();
        if ($this->_db->getTable('ElementSet')->findByName(self::ELEMENT_SET_NAME)) {
            throw new Omeka_Plugin_Installer_Exception(
                __('An element set by the name "%s" already exists. You must delete that element set to install this plugin.', self::ELEMENT_SET_NAME)
            );
        }
        $elementSetMetadata = array(
            'name' => self::ELEMENT_SET_NAME,
            'description' => __('Elements added by the Voices Helper plugin to complement the Voices theme.')
            );
        $elements = array(
            array('name' => __('Image Credit'), 
                  'description' => __('Short text that documents the source of an image for this collection.')
            )
        );
        insert_element_set($elementSetMetadata, $elements);
    }
}