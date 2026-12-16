<?php

namespace Palasthotel\Grid;

use Palasthotel\Grid\Model\Grid;

/**
 * @property Editor $editor
 * @author Palasthotel <rezeption@palasthotel.de>
 * @copyright Copyright (c) 2014, Palasthotel
 * @license GPL-3.0-or-later https://www.gnu.org/licenses/gpl-3.0.html
 * @package Palasthotel\Grid
 */

class ReuseContainerEditor
{
    public Editor $editor;
	
    public function __construct($editor){
        $this->editor = $editor;
    }

	public function getCSS($absolute=FALSE)
	{

		return $this->editor->getEditorCSS(false, $absolute);
	}

	public function getJS($language="en",$absolute=FALSE)
	{
		return $this->editor->getEditorJS($language,$absolute);
	}

  /**
   * @param Storage $storage
   * @param $editorlinkfunction
   * @param $deletelinkfunction
   * @param callable|null $trashlinkfunction optional, container id => url of a
   *   "put to trash" page. Without it no such link is shown.
   *
   * @return string
   */
	public function run($storage,$editorlinkfunction,$deletelinkfunction,$trashlinkfunction=null)
	{

		$containerIds=$this->editor->storage->getReuseContainerIds();
		$containerIds = $storage->fireHookAlter(
		    Core::ALTER_REUSE_CONTAINER_IDS,
            $containerIds
        );
		$usedIds=$storage->getReusedContainerIds();

		$grid = new Grid();
		$grid->storage=$this->editor->storage;
		$grid->container=array();
		foreach($containerIds as $id)
		{
			/**
			 * load container from reuse container
			 */
			$container=$storage->loadReuseContainer($id);
			$container->grid=$grid;
			$container->classes[] = "grid-reuse-container";


			$edit=new \grid_container();
			$edit->grid=$grid;
			$edit->storage=$storage;
			$edit->type="c-1d1";
			$edit->readmore="edit";
			$edit->slots=array();
			$edit->prolog=$container->reusetitle;
			$edit->readmoreurl=$editorlinkfunction($id);
			$edit->classes[] = "grid-reuse-container-edit";
			$epilogLinks=array();
			if(!in_array($id, $usedIds))
			{
				$epilogLinks[]="<a class='btn-delete' href=\"".$deletelinkfunction($id)."\">delete</a>";
			}
			if($trashlinkfunction!==null)
			{
				$epilogLinks[]="<a class='btn-trash' href=\"".htmlspecialchars((string)$trashlinkfunction($id),ENT_QUOTES)."\">put to trash</a>";
			}
			if(!empty($epilogLinks))
			{
				$edit->epilog=implode(" | ",$epilogLinks);
			}

			/**
			 * place to grid
			 * 1. reuse container with edit and container title
			 * 2. the original container to preview contents
			 */
			$grid->container[]=$edit;
			$grid->container[]=$container;

		}

		$grid = \grid_grid::build($grid);
		return "<div class='grid-reuse-container-list'>".$grid->render(TRUE)."</div>";
	}

	public function runEditor($id,$ckeditor,$ajax,$debugmode,$preview)
	{
		return $this->editor->getEditorHTML(
							"\"container:".$id."\"",
							"container",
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
			$grid_db->deleteReusableContainer($id);
			return TRUE;
		}
		ob_start();
?>
<form method="post">
<input type="hidden" name="grid_delete_id" value="<?php echo $id;?>">
<input type="submit" class="form-submit" value="Delete Container">
</form>
<?php
		$result=ob_get_contents();
		ob_end_clean();
		return $result;
	}
}
