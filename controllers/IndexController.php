<?php
class VoicesHelpers_IndexController extends Omeka_Controller_AbstractActionController
{
    /**
     * Expire the project stats cache and return to the dashboard, which rebuilds it.
     */
    public function refreshAction()
    {
        $user = current_user();
        if (!$user || $user->role !== 'super') {
            throw new Omeka_Controller_Exception_403;
        }
        if (file_exists(VOICES_HELPERS_LASTUPDATED)) {
            unlink(VOICES_HELPERS_LASTUPDATED);
        }
        $this->_helper->redirector->gotoUrl('/');
    }
}
