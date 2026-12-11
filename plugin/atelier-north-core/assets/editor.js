(function(wp){
  const h=wp.element.createElement;
  const preview = wp.serverSideRender.default || wp.serverSideRender;
  const blocks = {
    hero: ['Featured project hero', {
      heading: { type: 'string', default: 'Houses, rooms and' },
      emphasis: { type: 'string', default: 'small public buildings.' },
      linkLabel: { type: 'string', default: 'View project' }
    }],
    projects: ['Project collection', { limit: { type: 'integer', default: 6 } }],
    'process-drawing': ['Design process drawing'],
    'project-details': ['Project photograph & plan'],
    'next-project': ['Next project'],
    journal: ['Journal articles'],
    contact: ['Demonstration contact form'],
    disclosure: ['Portfolio disclosure'],
    'footer-contact': ['Developer contact']
  };

  Object.entries(blocks).forEach(([name, [title, attributes = {}]]) => {
    const block = 'atelier/' + name;
    wp.blocks.registerBlockType(block, {
      title,
      icon: 'building',
      category: 'widgets',
      attributes,
      edit({ attributes, setAttributes }) {
        const props = wp.blockEditor.useBlockProps();
        if (name === 'project-details' || name === 'next-project') {
          return h('p', props, title + ' uses the current project.');
        }
        let settings = null;
        if (name === 'hero') {
          settings = [['heading', 'Headline'], ['emphasis', 'Second line'], ['linkLabel', 'Link label']]
            .map(([key, label]) => h(wp.components.TextControl, {
              key, label, value: attributes[key], onChange: value => setAttributes({ [key]: value })
            }));
        }
        if (name === 'projects') {
          settings = h(wp.components.SelectControl, {
            label: 'Collection',
            value: attributes.limit,
            options: [{ label: 'All projects with filters', value: 6 }, { label: 'Featured projects below the lead', value: 3 }],
            onChange: value => setAttributes({ limit: Number(value) })
          });
        }
        return h('div', props,
          settings && h(wp.blockEditor.InspectorControls, {},
            h(wp.components.PanelBody, { title }, settings)),
          h(preview, { block, attributes })
        );
      },
      save: () => null
    });
  });
  function ProjectPanel(){
    const type=wp.data.useSelect(s=>s('core/editor').getCurrentPostType(),[]);
    const meta=wp.data.useSelect(s=>s('core/editor').getEditedPostAttribute('meta')||{},[]);
    const order=wp.data.useSelect(s=>s('core/editor').getEditedPostAttribute('menu_order')||0,[]);
    if(type!=='an_project')return null;
    const edit=wp.data.dispatch('core/editor').editPost;
    const set=(k,v)=>edit({meta:{...meta,[k]:v}});
    return h(wp.editPost.PluginDocumentSettingPanel,{name:'an-details',title:'Project details',className:'an-editor-details'},
      h(wp.components.Notice,{status:'info',isDismissible:false},'The featured image opens the project. Add further images in the editor.'),
      ...[['_an_location','Concept location'],['_an_year','Design year'],['_an_area','Floor area (m²)'],['_an_materials','Primary materials']].map(([k,label])=>h(wp.components.TextControl,{key:k,label,value:meta[k]||'',onChange:v=>set(k,v)})),
      h(wp.components.ToggleControl,{label:'Include in featured selection',checked:!!meta._an_featured,onChange:v=>set('_an_featured',v)}),
      h(wp.components.TextControl,{label:'Display order (lower comes first)',type:'number',value:order,onChange:v=>edit({menu_order:parseInt(v,10)||0})}),
      h(wp.blockEditor.MediaUploadCheck,{},h(wp.blockEditor.MediaUpload,{allowedTypes:['image'],value:meta._an_plan_id,onSelect:m=>set('_an_plan_id',m.id),render:({open})=>h(wp.components.Button,{variant:'secondary',onClick:open},meta._an_plan_id?'Replace plan image':'Choose a plan image')})),
      meta._an_plan_id?h(wp.components.Button,{isDestructive:true,onClick:()=>set('_an_plan_id',0)},'Remove plan image'):null,
      h(wp.components.SelectControl,{label:'Fallback concept diagram',help:'Illustrative only; upload your own plan for a new project.',value:meta._an_plan_kind||'',options:[{label:'None',value:''},{label:'Courtyard spatial study',value:'courtyard'},{label:'Coastal house',value:'coastal'},{label:'Window room',value:'window'},{label:'Reading pavilion',value:'reading'},{label:'Cabin',value:'cabin'},{label:'Bakery',value:'bakery'},{label:'Compact spatial study',value:'compact'}],onChange:v=>set('_an_plan_kind',v)})
    );
  }
  wp.plugins.registerPlugin('atelier-project-details',{render:ProjectPanel});
})(window.wp);
