<?php

namespace Palasthotel\Grid;


/**
 * @author Palasthotel <rezeption@palasthotel.de>
 * @copyright Copyright (c) 2020, Palasthotel
 * @license GPL-3.0-or-later https://www.gnu.org/licenses/gpl-3.0.html
 * @package Palasthotel\Grid
 */

class ReuseBoxEditor
{

    public Editor $editor;

    public function __construct(Editor $editor){
        $this->editor = $editor;
    }

	public function getCSS($absolute=FALSE)
	{
		return $this->editor->getEditorCSS(false, $absolute);
	}

	public function getJS($language='en',$absolute=FALSE)
	{
		return $this->editor->getEditorJS($language,$absolute);
	}

	/**
	 * @param callable      $editlinkfunction   box id => url of the editor
	 * @param callable      $deletelinkfunction box id => url of the delete page
	 * @param callable|null $trashlinkfunction  optional, box id => url of a "put to trash" page.
	 *                                          Without it no such link is shown.
	 *
	 * @return string
	 */
	public function run($editlinkfunction,$deletelinkfunction,$trashlinkfunction=null)
	{
		$grid=new \grid_grid();
		$grid->storage=$this->editor->storage;
		$boxIds=$this->editor->storage->getReuseableBoxIds();
		$usedIds=$this->editor->storage->getReusedBoxIds();

		$boxIds = $this->editor->storage->fireHookAlter(
			Core::ALTER_REUSE_BOX_IDS,
			$boxIds
		);

		$boxes=array();
		foreach($boxIds as $boxid)
		{
			$box = $this->editor->storage->loadReuseBox($boxid);
			$box->grid = $grid;
			$boxes[]=$box;
		}

		$grid->container=array();
		foreach($boxes as $box)
		{
			$container=new \grid_container();
			$container->storage=$this->editor->storage;
			$container->type="c-1d1";
			$container->readmore=t("edit");
			$container->readmoreurl=$editlinkfunction($box->boxid);
			$epilogLinks=array();
			if(!in_array($box->boxid, $usedIds))
			{
				$epilogLinks[]="<a href=\"".$deletelinkfunction($box->boxid)."\">delete</a>";
			}
			if($trashlinkfunction!==null)
			{
				$epilogLinks[]="<a href=\"".htmlspecialchars((string)$trashlinkfunction($box->boxid),ENT_QUOTES)."\">put to trash</a>";
			}
			if(!empty($epilogLinks))
			{
				$container->epilog=implode(" | ",$epilogLinks);
			}

			$container->slots=array();
			$container->slots[]=new \grid_slot();
			$container->slots[0]->storage=$this->editor->storage;
			$container->slots[0]->boxes=array();
			$container->slots[0]->boxes[]=$box;
            $container->title = $box->reusetitle;
			$grid->container[]=$container;
		}
		$html=$grid->render(TRUE);
		return "<div class='grid-reuse-box-list'>".$html."</div>";
	}

	public function runEditor( $id,$ckeditor,$ajax,$debugmode,$preview)
	{
		return $this->editor->getEditorHTML(
			"\"box:".$id."\"",
			"box",
			$ckeditor,
			$ajax,
			$debugmode,
			$preview,
			'');
	}

	public function runDelete($grid_db,$id)
	{
		if(isset($_POST) && !empty($_POST) && $_POST['grid_delete_id']==$id)
		{
			$grid_db->deleteReusableBox($id);
			return TRUE;
		}
		ob_start();
?>
<form method="post">
<input type="hidden" name="grid_delete_id" value="<?php echo $id;?>">
<input type="submit" class="form-submit" value="Delete Box">
</form>
<?php
		$result=ob_get_contents();
		ob_end_clean();
		return $result;
	}
}
